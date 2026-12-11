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
use Relay\Sites\KansasCityCurrent;

final class Current implements Parser
{
    /**
     * The URL for the index page to be scraped.
     */
    public function target(): string
    {
        return 'https://www.kansascitycurrent.com/news';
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

        foreach ($dom->querySelectorAll('a.news-story-tile') as $link) {
            $path = $link->getAttribute('href') ?? '';
            $key = (string) Str::of($path)->afterLast('/');
            $url = (string) $base->withPath($path);

            $entries->push(new Entry($url, $key, ['url' => $url, 'key' => $key]));
        }

        if ($entries->isEmpty()) {
            Log::error("Could not find any Kansas City Current news tiles in {$this->target()}");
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
        $article->site = KansasCityCurrent::slug();

        // Title
        $article->title = Str::of($dom->querySelector('h1.news-article-headline')->textContent ?? '')->squish()->toString();
        if ($article->title === '') {
            throw new \Exception("Could not find article title: {$context['url']}");
        }

        // Key
        $article->key = $context['key'];

        // Link
        $article->link = $context['url'];

        // Author
        $article->author = 'Kansas City Current';

        // Image
        $node = $dom->querySelector('.news-hero-background img');
        $image = $node
            ? Str::of($node->getAttribute('src') ?? '')->trim()
            : Str::of('');
        if ($image->isNotEmpty()) {
            $image = $image
                ->prepend("<p><img src=\"https://www.kansascitycurrent.com")
                ->append("\" alt=\"{$article->title}\" /></p>\n\n");
        }

        // Summary
        $text = Str::of($dom->querySelector('.page-modules .html-area p')->textContent ?? '')->squish();
        if ($text->isEmpty()) {
            throw new \Exception("Could not find article summary: {$context['url']}");
        }
        $summary = $text->prepend('<p>')->append('</p>')->toString();

        $article->summary = $image->isNotEmpty()
            ? (string) $image->append($summary)
            : $summary;

        // Publication Date: "The Latest | Dec 10, 2026"
        $timestamp = Str::of($dom->querySelector('p.news-article-date')->textContent ?? '')
            ->afterLast('|')
            ->replace("\u{00A0}", ' ')
            ->trim()
            ->toString();
        if ($timestamp === '') {
            throw new \Exception("Could not find publication date: {$context['url']}");
        }
        $article->published_at = new CarbonImmutable($timestamp);

        return $article;
    }
}
