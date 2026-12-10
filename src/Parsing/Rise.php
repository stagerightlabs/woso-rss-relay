<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Relay\Article;
use Relay\Sites\VancouverRise;

final class Rise implements Parser
{
    /**
     * Fetch the contents of the source index page.
     */
    public function target(): string
    {
        return 'https://www.vanrisefc.com/news';
    }

    /**
     * Parse the news content into a list of entries.
     *
     *  @return Collection<array-key, Entry>
     */
    public function entries(Response $response): Collection
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        /** @var Collection<int, Entry> $entries */
        $entries = new Collection();

        $count = 0;
        foreach ($dom->querySelectorAll('.entries-list-item') as $entry) {
            $count++;
            if ($count > 6) {
                break;
            }

            $link = $entry->querySelector('a');
            $path = $link ? ($link->getAttribute('href') ?? '') : '';
            $key = (string) Str::of($path)->afterLast('/');
            $url = (string) Str::of($path)->before('?');

            if (Str::contains($url, '/news/')) {
                $entries->push(new Entry($url, $key, ['url' => $url, 'key' => $key]));
            }
        }

        if ($entries->isEmpty()) {
            Log::error("Could not find any Vancouver Rise news entries in {$this->target()}");
        }

        return $entries;
    }

    /**
     * Create an article from rss entry content.
     */
    public function article(Response $response, array $context = []): Article
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        $article = new Article();

        // Slug
        $article->site = VancouverRise::slug();

        // Title
        $article->title = Str::of($dom->querySelector('.news-article h3')->textContent ?? '')->squish()->toString();
        if ($article->title === '') {
            throw new \Exception("Could not find article title: {$context['url']}");
        }

        // Key
        $article->key = $context['key'];

        // Link
        $article->link = $context['url'];

        // Author
        $article->author = 'Vancouver Rise FC';

        // Image
        $node = $dom->querySelector('.news-article img');
        $image = $node
            ? Str::of($node->getAttribute('src') ?? '')->trim()
            : Str::of('');
        if ($image->isNotEmpty()) {
            $image = $image
                ->prepend("<p><img src=\"")
                ->append("\" alt=\"{$article->title}\" /></p>\n\n");
        }

        // Summary: the first two non-empty paragraphs of the body.
        $paragraphs = (new Collection($dom->querySelectorAll('.news-article .rich-text p')))
            ->map(fn($p) => Str::of($p->textContent ?? '')->squish()->toString())
            ->filter()
            ->take(2);
        if ($paragraphs->isEmpty()) {
            throw new \Exception("Could not find article paragraphs: {$context['url']}");
        }
        $summary = $paragraphs->map(fn(string $p) => "<p>{$p}</p>\n")->implode('');

        $article->summary = $image->isNotEmpty()
            ? $image->append($summary)->toString()
            : $summary;

        // Publication Date: "December 10, 2026", with no time or zone
        $timestamp = Str::of($dom->querySelector('.news-article div.text-tag')->textContent ?? '')->squish()->toString();
        if ($timestamp === '') {
            throw new \Exception("Could not find publication date: {$context['url']}");
        }
        $article->published_at = new CarbonImmutable($timestamp, 'UTC');


        return $article;
    }
}
