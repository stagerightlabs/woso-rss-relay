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
use Relay\Sites\AtlantaCity;

final class Atlanta implements Parser
{
    /**
     * The URL for the index page to be scraped.
     */
    public function target(): string
    {
        return 'https://www.atlcty.com/news';
    }

    /**
     * Parse an index response into a list of entries.
     *
     * The newest story is featured above the grid of older ones, with its own
     * class. The navigation links to news pages too, so both are named.
     *
     * @return Collection<array-key, Entry>
     */
    public function entries(Response $response): Collection
    {
        $dom = \Dom\HTMLDocument::createFromString($response->body(), LIBXML_NOERROR);
        /** @var Collection<int, Entry> $entries */
        $entries = new Collection();
        $base = Uri::of($this->target());

        foreach ($dom->querySelectorAll('a.featured-article__container, a.news__article--link') as $link) {
            $path = $link->getAttribute('href') ?? '';
            if (!Str::startsWith($path, '/news/')) {
                continue;
            }

            $key = (string) Str::of($path)->afterLast('/');
            $url = (string) $base->withPath($path);

            $entries->push(new Entry($url, $key, ['url' => $url, 'key' => $key]));

            if ($entries->count() >= 10) {
                break;
            }
        }

        if ($entries->isEmpty()) {
            Log::error("Could not find any Atlanta City FC news cards in {$this->target()}");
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

        $title = Str::of($dom->querySelector('.article--title h1')->textContent ?? '')->squish()->toString();
        if ($title === '') {
            throw new \Exception("Could not find article title: {$context['url']}");
        }

        $body = $dom->querySelector('.article--body');
        if (!$body) {
            throw new \Exception("Could not find article content: {$context['url']}");
        }

        // The editor leaves behind blocks holding only a zero-width joiner.
        $blocks = (new Collection(iterator_to_array($body->childNodes, false)))
            ->whereInstanceOf(\Dom\Element::class)
            ->filter(fn($node) => Str::of($node->textContent ?? '')->remove("\u{200D}")->squish()->isNotEmpty()
                || $node->querySelector('img, iframe'));

        $summary = $blocks->first(fn($node) => $node->localName === 'p' && Str::of($node->textContent ?? '')->squish()->isNotEmpty());
        if (!$summary) {
            throw new \Exception("Could not find article paragraphs: {$context['url']}");
        }

        // Only the day is given: "December 10, 2026", in Atlanta.
        $date = Str::of($dom->querySelector('.article-author-date--wrapper > div:last-child')->textContent ?? '')->squish()->toString();
        if ($date === '') {
            throw new \Exception("Could not find publication date: {$context['url']}");
        }

        $content = $blocks->map(function (\Dom\Element $node) use ($dom) {
            foreach ([$node, ...$node->querySelectorAll('*')] as $element) {
                foreach (['class', 'style', 'id'] as $attribute) {
                    $element->removeAttribute($attribute);
                }
            }

            return $dom->saveHtml($node);
        })->implode("\n");

        $src = $dom->querySelector('.article-img--container img')?->getAttribute('src');
        $image = $src ? '<p><img src="' . e($src) . '" alt="' . e($title) . "\" /></p>\n\n" : '';
        // The feeds serve only the summary, so it leads with the image too.
        $lead = e(Str::of($summary->textContent ?? '')->squish()->toString(), false);

        $article = new Article();
        $article->site = AtlantaCity::slug();
        $article->key = $context['key'];
        $article->link = $context['url'];
        $article->title = $title;
        $article->author = Str::of($dom->querySelector('.article-author--container > div:last-child')->textContent ?? '')->squish()->toString() ?: 'Atlanta City FC';
        $article->summary = "{$image}<p>{$lead}</p>\n";
        $article->content = $image . $content;
        $article->published_at = (new CarbonImmutable($date, 'America/New_York'))->utc();

        return $article;
    }
}
