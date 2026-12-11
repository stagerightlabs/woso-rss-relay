<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Relay\Article;
use Relay\Sites\UsSoccer;

final class UnitedStates implements Parser
{
    /**
     * The target URL for the parser.
     */
    public function target(): string
    {
        return 'https://www.ussoccer.com/teams/uswnt/stories';
    }

    /**
     * Parse the entries from the response.
     *
     * @return Collection<array-key, Entry>
     */
    public function entries(Response $response): Collection
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        /** @var Collection<int, Entry> $entries */
        $entries = new Collection();
        $base = Uri::of($this->target());

        foreach ($dom->querySelectorAll('[class^="StoryGrid_hideOnMobile"] section[class^="StoryCard_Card__"]') as $link) {
            $path = $link->querySelector('a')?->getAttribute('href') ?? '';
            $key = (string) Str::of($path)->afterLast('/');
            $url = (string) $base->withPath($path);

            $entries->push(new Entry($url, $key, ['url' => $url, 'key' => $key]));
        }

        if ($entries->isEmpty()) {
            Log::error("Could not find any US Soccer story cards in {$this->target()}");
        }

        return $entries;
    }

    /**
     * Parse the article from the response.
     *
     * The site uses CSS modules, so class names carry a build hash
     * ("P1Story_wrap__PSpnZ"); match on the stable prefix instead.
     */
    public function article(Response $response, array $context = []): Article
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        $article = new Article();
        $article->site = UsSoccer::slug();
        $article->key = $context['key'];
        $article->link = $context['url'];
        $article->author = 'US Soccer';

        // Title
        $article->title = Str::of($dom->querySelector('[class*="P1Story_wrap__"] h1')->textContent ?? '')->squish()->toString();
        if ($article->title === '') {
            throw new \Exception("Could not find article title: {$context['url']}");
        }

        // Image
        $node = $dom->querySelector('[class*="P1Story_desktopImageContainer__"] figure img');
        $image = Str::of($node?->getAttribute('src') ?? '')->trim();
        if ($image->isNotEmpty()) {
            $image = $image
                ->prepend("<p><img src=\"")
                ->append("\" alt=\"{$article->title}\" /></p>\n\n");
        }

        // Summary: the first three non-empty paragraphs of the body. Older
        // stories wrap the body in a TextBlock; newer ones don't, but both
        // use a single .prose container.
        $paragraphs = (new Collection($dom->querySelectorAll('.prose p')))
            ->map(fn($p) => Str::of($p->textContent ?? '')->squish()->toString())
            ->filter()
            ->take(3);
        if ($paragraphs->isEmpty()) {
            throw new \Exception("Could not find article paragraphs: {$context['url']}");
        }
        $summary = $paragraphs->map(fn(string $p) => "<p>{$p}</p>\n")->implode('');

        $article->summary = $image->isNotEmpty()
            ? $image->append($summary)->toString()
            : $summary;

        // Publication Date: "December 10, 2026", with no time or zone
        $timestamp = Str::of($dom->querySelector('[class*="P1Story_meta__"] time')->textContent ?? '')->squish()->toString();
        if ($timestamp === '') {
            throw new \Exception("Could not find publication date: {$context['url']}");
        }
        $article->published_at = new CarbonImmutable($timestamp, 'UTC');

        return $article;
    }
}
