<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Relay\Article;
use Relay\Sites\GothamFC;

final class Gotham implements Parser
{
    /**
     * The URL for the index page to be scraped.
     *
     * The club's Sanity dataset is no longer publicly queryable, so the news
     * records are read from the Next.js payload embedded in the news page.
     */
    public function target(): string
    {
        return 'https://www.gothamfc.com/news';
    }

    /**
     * Parse an index response into a list of entries.
     *
     * @return Collection<array-key, Entry>
     */
    public function entries(Response $response): Collection
    {
        $entries = $this->records($response->body())
            ->unique('_id')
            ->sortByDesc('publishedAt')
            ->values()
            ->map(function (array $record) {
                $url = 'https://www.gothamfc.com' . $record['slug'];

                return new Entry(
                    url: $url,
                    key: $record['_id'],
                    context: [
                        'date' => $record['publishedAt'],
                        'url' => $url,
                        'key' => $record['_id'],
                    ],
                );
            });

        if ($entries->isEmpty()) {
            Log::error("Could not find any Gotham news records in {$this->target()}");
        }

        return $entries;
    }

    /**
     * Find the news records in the React Server Components payload that
     * Next.js streams into the page through `self.__next_f.push()` calls.
     *
     * @return Collection<array-key, array{_id: string, publishedAt: string, slug: string}>
     */
    private function records(string $html): Collection
    {
        preg_match_all('/self\.__next_f\.push\(\[1,("(?:[^"\\\\]++|\\\\.)*+")\]\)/s', $html, $matches);
        $payload = (new Collection($matches[1]))
            ->map(fn(string $chunk) => json_decode($chunk))
            ->filter(fn($chunk) => is_string($chunk))
            ->implode('');

        // Each payload row is "{id}:{json}"; rows that aren't JSON are skipped.
        $records = new Collection();
        foreach (preg_split('/\n(?=[0-9a-f]+:)/', $payload) ?: [] as $row) {
            $data = json_decode(Str::after($row, ':'), true);
            if (is_array($data)) {
                $this->collect($data, $records);
            }
        }

        return $records;
    }

    /**
     * Walk a decoded payload row, collecting every news record in it.
     *
     * @param array<array-key, mixed> $node
     * @param Collection<array-key, array{_id: string, publishedAt: string, slug: string}> $records
     */
    private function collect(array $node, Collection $records): void
    {
        $id = $node['_id'] ?? null;
        $date = $node['publishedAt'] ?? null;
        $slug = $node['slug']['current'] ?? null;
        if (is_string($id) && is_string($date) && is_string($slug) && str_starts_with($slug, '/news/')) {
            $records->push(['_id' => $id, 'publishedAt' => $date, 'slug' => $slug]);
        }

        foreach ($node as $child) {
            if (is_array($child)) {
                $this->collect($child, $records);
            }
        }
    }

    /**
     * Create an article from a content response
     *
     * @param array<string,string> $context
     * @return Article
     */
    public function article(Response $response, $context = []): Article
    {
        $html = \DOM\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        $container = $html->querySelector('[data-sentry-component="NewsItemContainer"]');
        if (!$container) {
            throw new \Exception('Could not find article content');
        }

        $sections = $container->querySelectorAll('[data-sentry-component="Padder"]');

        // Create a new article
        $article = new Article();
        $article->site = GothamFC::slug();

        // Title
        $hero = $sections->item(0);
        if (!$hero) {
            throw new \Exception('Could not find hero content');
        }
        $h1 = $hero->querySelector('h1');
        if (!$h1) {
            throw new \Exception('Could not find hero H1 content');
        }
        $article->title = Str::of($h1->textContent ?? '')->squish()->toString();

        // Key
        $article->key = $context['key'];

        // Link
        $article->link = $context['url'];

        // Author
        $article->author = 'Gotham FC';

        // Image
        $image = $container->querySelector('img[sizes="600px md:1400px"]');
        if (!$image) {
            throw new \Exception("Could not find image content: {$context['url']}");
        }
        // Extract the raw image source
        $raw = (new Collection(explode("\n", $image->getAttribute('srcset') ?? '')))
            ->filter()
            ->first();
        if (!$raw) {
            Log::error("Could not find image path: {$context['url']}");
        }
        // The srcset points at the Next.js image proxy; take the Sanity URL
        // from its "url" parameter and request a preferable size.
        $source = Uri::of(Str::of($raw ?? '')->trim()->before(' ')->toString())->query()->get('url');
        $uri = Uri::of(is_string($source) ? $source : '');
        $image = $uri->isEmpty()
            ? Str::of('')
            : Str::of((string) $uri->withQuery(['w' => '1200', 'q' => 75]));

        // Content
        $paragraphs = $sections->item(1)?->querySelectorAll('div p');
        if (!$paragraphs) {
            throw new \Exception('Could not find paragraph content');
        }
        $content = LazyCollection::make($paragraphs)->map(function ($node) {
            return Str::of($node->innerHTML)
                ->replaceMatches('/class=".*?"/i', '')
                ->replaceMatches('/style=".*?"/i', '')
                ->prepend('<p>')
                ->append('</p>')
                ->squish()
                ->toString();
        })->implode("\n");
        if ($image->length() > 0) {
            $tag = $image
                ->prepend("<p><img src=\"")
                ->append("\" alt=\"{$article->title}\" /></p>\n\n")
                ->toString();

            $content = $tag . $content;
        }
        $article->content = $content;

        // Summary
        $summary = $paragraphs->item(0);
        if (!$summary) {
            throw new \Exception('Could not find summary content');
        }
        $article->summary = Str::of($summary->textContent ?? '')
            ->replaceMatches('/class=".*?"/i', '')
            ->replaceMatches('/style=".*?"/i', '')
            ->squish()
            ->toString();

        $article->published_at = new CarbonImmutable($context['date']);

        return $article;
    }
}
