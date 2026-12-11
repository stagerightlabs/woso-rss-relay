<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Relay\Article;
use Relay\Sites\CalgaryWild;

final class Wild implements Parser
{
    /**
     * Fetch the contents of the source index page.
     */
    public function target(): string
    {
        return 'https://www.calgarywildfc.com/news';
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

        foreach ($dom->querySelectorAll('article') as $card) {
            $path = $card->querySelector('a[href^="/news/"]')?->getAttribute('href');
            $date = $card->querySelector('time[datetime]')?->getAttribute('datetime');
            if (!$path || !$date) {
                continue;
            }

            $key = Str::of($path)->before('?')->trim('/')->afterLast('/')->toString();
            $url = "https://www.calgarywildfc.com/news/{$key}/";
            $entries->push(new Entry($url, $key, ['url' => $url, 'key' => $key, 'date' => $date]));

            if ($entries->count() >= 6) {
                break;
            }
        }

        if ($entries->isEmpty()) {
            Log::error("Could not find any Calgary Wild news cards in {$this->target()}");
        }

        return $entries;
    }

    /**
     * Create an article from a content response.
     *
     * @param array<string,string> $context
     */
    public function article(Response $response, array $context = []): Article
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        $container = $dom->querySelector('article');
        if (!$container) {
            throw new \Exception("Could not find article content: {$context['url']}");
        }

        $article = new Article();

        // Slug
        $article->site = CalgaryWild::slug();

        // Title
        $title = Str::of($container->querySelector('header h1')->textContent ?? '')->squish()->toString();
        if ($title === '') {
            throw new \Exception("Could not find article title: {$context['url']}");
        }
        $article->title = $title;

        // Key
        $article->key = $context['key'];

        // Link
        $article->link = $context['url'];

        // Author
        $article->author = 'Calgary Wild FC';

        // Image: the lead image follows the header; its src is site-relative.
        $src = Str::of($container->querySelector('header ~ img')?->getAttribute('src') ?? '')->trim();
        $image = $src->isEmpty()
            ? Str::of('')
            : $src->when($src->startsWith('/'), fn($s) => $s->prepend('https://www.calgarywildfc.com'))
                ->prepend("<p><img src=\"")
                ->append("\" alt=\"{$article->title}\" /></p>\n\n");

        // Summary: the first two paragraphs of the body.
        $paragraphs = (new Collection($container->querySelectorAll('header ~ div > p')))
            ->map(fn($p) => Str::of($p->textContent ?? '')->squish()->toString())
            ->filter()
            ->take(2);
        if ($paragraphs->isEmpty()) {
            throw new \Exception("Could not find article paragraphs: {$context['url']}");
        }
        $summary = $paragraphs->map(fn(string $p) => "<p>{$p}</p>\n")->implode('');
        $article->summary = $image->append($summary)->toString();

        // Publication Date: the index's timestamp is UTC with an explicit
        // zone; the article page's own datetime has no zone.
        $timestamp = $context['date']
            ?? $container->querySelector('header time[datetime]')?->getAttribute('datetime');
        if (!$timestamp) {
            throw new \Exception("Could not find publication date: {$context['url']}");
        }
        $article->published_at = new CarbonImmutable($timestamp, 'UTC');

        return $article;
    }
}
