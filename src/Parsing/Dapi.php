<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Relay\Article;

/**
 * Sites built on the same platform as nwslsoccer.com, which serves their
 * news from a JSON API on the "dapi" subdomain.
 */
abstract class Dapi implements Parser
{
    /**
     * The slug of the site the articles belong to.
     */
    abstract protected function site(): string;

    /**
     * The host of the public website.
     */
    abstract protected function host(): string;

    /**
     * The author to use when an article doesn't name one.
     */
    protected function defaultAuthor(): ?string
    {
        return null;
    }

    /**
     * Fetch the contents of the source index page.
     */
    public function target(): string
    {
        $domain = Str::after($this->host(), 'www.');

        return "https://dapi.{$domain}/v2/content/en-us/sel-latest-news";
    }

    /**
     * Parse the news content into a list of entries.
     *
     *  @return Collection<array-key, Entry>
     */
    public function entries(Response $response): Collection
    {
        $entries = $response->collect('items')
            ->filter(fn($item) => is_string($item['selfUrl'] ?? null) && is_string($item['_entityId'] ?? null))
            ->map(fn(array $item) => new Entry($item['selfUrl'], $item['_entityId']))
            ->values();

        if ($entries->isEmpty()) {
            Log::error("Could not find any news entries in {$this->target()}");
        }

        return $entries;
    }

    /**
     * Create an article from rss entry content.
     */
    public function article(Response $response, array $context = []): Article
    {
        $json = $response->json();

        $article = new Article();
        $article->site = $this->site();
        $article->key = Arr::get($json, '_entityId');
        $article->title = $this->clean(Arr::get($json, 'title'));
        if ($article->title === '') {
            throw new \Exception('Could not find article title: ' . Arr::get($json, 'slug'));
        }
        $article->link = "https://{$this->host()}/news/" . Arr::get($json, 'slug');
        $article->author = Arr::get($json, 'fields.author') ?: $this->defaultAuthor();
        // Articles are split into markdown sections around embeds (tweets,
        // tables, videos); keep every section, in order, and drop the embeds.
        $content = (new Collection(Arr::get($json, 'parts')))
            ->filter(fn($part) => $part['type'] == 'markdown' && is_string($part['content'] ?? null))
            ->map(fn($part) => trim($part['content']))
            ->filter()
            ->implode("\n\n");
        $content = Str::of($content)->markdown(['html_input' => 'strip']);
        $image = $this->image(Arr::get($json, 'thumbnail.templateUrl'), $article->title) ?? '';
        $article->content = $image . $content;
        // The feeds serve only the summary, so it leads with the image too.
        $article->summary = $image . $this->paragraphs(Arr::get($json, 'summary'));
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
     * Turn each line of a plain text value into a paragraph.
     */
    private function paragraphs(mixed $value): string
    {
        return (new Collection(preg_split('/\R/u', $this->clean($value)) ?: []))
            ->map(fn(string $line) => $this->clean($line))
            ->filter()
            ->map(fn(string $line) => '<p>' . e($line, false) . "</p>\n")
            ->implode('');
    }

    /**
     * Prepare an image tag from the thumbnail's URL template.
     */
    private function image(mixed $template, string $alt): ?string
    {
        if (!is_string($template) || !Str::contains($template, '{formatInstructions}')) {
            return null;
        }

        $url = Str::replace('{formatInstructions}', 't_ratio21_9-size60', $template);

        return "<p><img src=\"{$url}\" alt=\"{$alt}\" /></p>\n\n";
    }
}
