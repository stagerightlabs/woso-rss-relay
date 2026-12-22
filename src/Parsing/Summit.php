<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Relay\Article;
use Relay\Sites\DenverSummit;

final class Summit implements Parser
{
    /**
     * The URL for the index page to be scraped.
     *
     * The club's WordPress feed and JSON API refuse non-browser clients, so
     * the news pages themselves are read.
     */
    public function target(): string
    {
        return 'https://www.denversummitfc.com/news/';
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

        foreach ($dom->querySelectorAll('article.news-card[data-article-id]') as $card) {
            $key = $card->getAttribute('data-article-id');
            $url = $card->querySelector('a[href]')?->getAttribute('href');
            $date = $card->querySelector('time[datetime]')?->getAttribute('datetime');
            if (!$key || !$url || !$date) {
                continue;
            }

            $entries->push(new Entry($url, $key, ['url' => $url, 'key' => $key, 'date' => $date]));

            if ($entries->count() >= 10) {
                break;
            }
        }

        if ($entries->isEmpty()) {
            Log::error("Could not find any Denver Summit news cards in {$this->target()}");
        }

        return $entries;
    }

    /**
     * Create an article from a content response.
     *
     * The page repeats the headline and image in <meta> tags, so the selectors
     * name the visible elements.
     *
     * @param array<string,string> $context
     */
    public function article(Response $response, array $context = []): Article
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);

        $title = Str::of($dom->querySelector('h1[itemprop="headline"]')->textContent ?? '')->squish()->toString();
        if ($title === '') {
            throw new \Exception("Could not find article title: {$context['url']}");
        }

        $body = $dom->querySelector('[itemprop="articleBody"]');
        if (!$body) {
            throw new \Exception("Could not find article content: {$context['url']}");
        }

        // The text is spread across nested blocks; take each text element once,
        // in order, leaving out those already inside a list or quote.
        $blocks = (new Collection($body->querySelectorAll('h1, h2, h3, h4, p, ul, ol, blockquote')))
            ->filter(fn($node) => !$node->parentElement?->closest('ul, ol, blockquote'))
            ->filter(fn($node) => Str::of($node->textContent ?? '')->squish()->isNotEmpty());

        $summary = $blocks->first(fn($node) => $node->localName === 'p');
        if (!$summary) {
            throw new \Exception("Could not find article paragraphs: {$context['url']}");
        }

        $timestamp = $context['date'] ?? $dom->querySelector('time[datetime]')?->getAttribute('datetime');
        if (!$timestamp) {
            throw new \Exception("Could not find publication date: {$context['url']}");
        }

        $content = $blocks->map(function ($node) {
            $inner = Str::of($node->innerHTML)
                ->replaceMatches('/\s(class|style)=".*?"/i', '')
                ->squish();

            return "<{$node->localName}>{$inner}</{$node->localName}>";
        })->implode("\n");

        $src = $dom->querySelector('img[itemprop="image"]')?->getAttribute('src');
        $image = $src ? '<p><img src="' . $src . '" alt="' . e($title) . "\" /></p>\n\n" : '';
        // The feeds serve only the summary, so it leads with the image too.
        $lead = e(Str::of($summary->textContent ?? '')->squish()->toString(), false);

        $article = new Article();
        $article->site = DenverSummit::slug();
        $article->key = $context['key'];
        $article->link = $context['url'];
        $article->title = $title;
        $article->author = 'Denver Summit FC';
        $article->summary = "{$image}<p>{$lead}</p>\n";
        $article->content = $image . $content;
        $article->published_at = (new CarbonImmutable($timestamp))->utc();

        return $article;
    }
}
