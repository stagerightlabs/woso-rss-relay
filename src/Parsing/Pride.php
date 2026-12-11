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
use Relay\Sites\OrlandoPride;

final class Pride implements Parser
{
    /**
     * The URL for the index page to be scraped.
     */
    public function target(): string
    {
        return 'https://www.orlandocitysc.com/pride/news/';
    }

    /**
     * Parse an index response into a list of entries.
     *
     * @return Collection<array-key, Entry>
     */
    public function entries(Response $response): Collection
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        /** @var Collection<int, Entry> $entries */
        $entries = new Collection();
        $base = Uri::of($this->target());

        foreach ($dom->querySelectorAll('.fm-card-wrap.-story') as $link) {
            $path = $link->getAttribute('href') ?? '';
            $key = (string) Str::of($path)->afterLast('/');
            $url = (string) $base->withPath($path);

            $entries->push(new Entry($url, $key, ['url' => $url, 'key' => $key]));
        }

        if ($entries->isEmpty()) {
            Log::error("Could not find any Orlando Pride story cards in {$this->target()}");
        }

        return $entries;
    }

    /**
     * Create an article from a content response.
     *
     * @param array<string,string> $context
     * @return Article
     */
    public function article(Response $response, $context = []): Article
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        $article = new Article();

        // Slug
        $article->site = OrlandoPride::slug();

        // Title
        $article->title = Str::of($dom->querySelector('h1.oc-c-article__title')->textContent ?? '')->squish()->toString();
        if ($article->title === '') {
            throw new \Exception("Could not find article title: {$context['url']}");
        }

        // Key
        $article->key = $context['key'];

        // Link
        $article->link = $context['url'];

        // Author
        $article->author = Str::of($dom->querySelector('.oc-c-article__author-name')->textContent ?? '')->squish()->toString() ?: 'Orlando Pride';

        // Image
        $node = $dom->querySelector('.oc-c-article__header-image img');
        $image = $node
            ? Str::of($node->getAttribute('src') ?? '')->trim()
            : Str::of('');
        if ($image->isNotEmpty()) {
            $image = $image
                ->prepend("<p><img src=\"")
                ->append("\" alt=\"{$article->title}\" /></p>\n\n");
        }

        // Summary: the first two paragraphs of the body. Some articles open
        // with a one-line subhead, so a single paragraph isn't enough.
        $paragraphs = (new Collection($dom->querySelectorAll('.oc-c-body-part--text p')))
            ->map(fn($p) => Str::of($p->textContent ?? '')->squish()->toString())
            ->filter()
            ->take(2);
        if ($paragraphs->isEmpty()) {
            throw new \Exception("Could not find article paragraphs: {$context['url']}");
        }
        $summary = $paragraphs->map(fn(string $p) => "<p>{$p}</p>\n")->implode('');

        $article->summary = $image->isNotEmpty()
            ? (string) $image->append($summary)
            : $summary;

        // Publication Date: "12/10/2026 22:15:11", in UTC
        $timestamp = Str::of($dom->querySelector('p[data-datetime]')?->getAttribute('data-datetime') ?? '')->trim()->toString();
        if ($timestamp === '') {
            throw new \Exception("Could not find publication date: {$context['url']}");
        }
        $article->published_at = new CarbonImmutable($timestamp, 'UTC');

        return $article;
    }
}
