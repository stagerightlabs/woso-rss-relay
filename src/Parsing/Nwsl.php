<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Relay\Article;
use Relay\Sites\Nwsl as NwslSite;

final class Nwsl implements Parser
{
    /**
     * Fetch the contents of the source index page.
     */
    public function target(): string
    {
        return 'https://www.nwslsoccer.com/api/dapi/selection/latest-news';
    }

    /**
     * Parse the news content into a list of entries.
     *
     *  @return Collection<array-key, Entry>
     */
    public function entries(Response $response): Collection
    {
        return $response->collect('items')->map(function (array $arr) {
            return new Entry(strval($arr['selfUrl']), strval($arr['_entityId']));
        });
    }

    /**
     * Create an article from rss entry content.
     */
    public function article(Response $response, array $context = []): Article
    {
        $json = $response->json();

        $article = new Article();
        $article->site = NwslSite::slug();
        $article->key = Arr::get($json, '_entityId');
        $article->title = $this->clean(Arr::get($json, 'title'));
        if ($article->title === '') {
            throw new \Exception('Could not find article title: ' . Arr::get($json, 'slug'));
        }
        $article->link = 'https://www.nwslsoccer.com/news/' . Arr::get($json, 'slug');
        $article->author = Arr::get($json, 'fields.author');
        $article->summary = $this->clean(Arr::get($json, 'summary'));
        // Articles are split into markdown sections around embeds (tweets,
        // tables, videos); keep every section, in order, and drop the embeds.
        $content = (new Collection(Arr::get($json, 'parts')))
            ->filter(fn($part) => $part['type'] == 'markdown' && is_string($part['content'] ?? null))
            ->map(fn($part) => trim($part['content']))
            ->filter()
            ->implode("\n\n");
        $content = Str::of($content)->markdown(['html_input' => 'strip']);
        if ($image = $this->image(Arr::get($json, 'thumbnail.thumbnailUrl'), $article->title)) {
            $content = $content->prepend($image);
        }
        $article->content = $content->toString();
        $publishedAt = Arr::get($json, 'contentDate');
        if (!is_string($publishedAt) || $publishedAt === '') {
            throw new \Exception('Could not find publication date: ' . Arr::get($json, 'slug'));
        }
        $article->published_at = new CarbonImmutable($publishedAt);

        return $article;
    }

    /**
     * Trim whitespace, including zero-width spaces, from the ends of a value.
     */
    private function clean(mixed $value): string
    {
        return Str::of(is_string($value) ? $value : '')
            ->replaceMatches('/^[\s\x{200B}\x{FEFF}]+|[\s\x{200B}\x{FEFF}]+$/u', '')
            ->toString();
    }

    /**
     * Prepare an image URL for the article.
     */
    private function image(?string $thumbnail, string $alt): ?string
    {
        $parts = explode("/prd/", $thumbnail ?? "");

        if (count($parts) == 1) {
            return null;
        }

        if (Str::contains($parts[1], '/')) {
            return null;
        }

        return Str::of('https://www.nwslsoccer.com/_next/image?url=https%3A%2F%2Fimages.nwslsoccer.com%2Fimage%2Fprivate%2Ft_ratio21_9-size60%2Fprd%2F[STORAGE]&w=1920&q=75')
            ->replace('[STORAGE]', $parts[1])
            ->prepend("<p><img src=\"")
            ->append("\" alt=\"{$alt}\" /></p>\n\n")
            ->toString();
    }
}
