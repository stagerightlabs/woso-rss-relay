<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ResolvesSite;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Relay\Article;
use Relay\Parsing\Entry;
use Symfony\Component\Console\Formatter\OutputFormatter;

final class Inspect extends Command
{
    use ResolvesSite;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:inspect
        {site : The slug of the site to inspect}
        {--entry=0 : The index entry to fetch and parse as an article}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Run a site's parser against the live site and show the result without saving it";

    /**
     * How close to "now" a publication date can be before it looks like a fallback.
     */
    private const FALLBACK_WINDOW_MINUTES = 5;

    /**
     * Problems found while inspecting the site.
     *
     * @var list<string>
     */
    private array $warnings = [];

    public function __construct(private Factory $http)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        /** @var string $slug */
        $slug = $this->argument('site');
        $site = $this->resolveSite($slug);
        if (!$site) {
            return self::FAILURE;
        }

        $parser = $site->parser();
        if (!$parser) {
            $this->components->error("{$site->title()} has no parser to inspect.");

            return self::FAILURE;
        }

        // Index
        $this->heading('Index', $parser->target());
        $response = $this->fetch($parser->target());
        if (!$response) {
            return self::FAILURE;
        }

        $entries = $parser->entries($response);
        $this->inspectEntries($entries);
        if ($entries->isEmpty()) {
            return $this->finish();
        }

        // Article
        $index = $this->option('entry');
        $entry = is_numeric($index) ? $entries->values()->get((int) $index) : null;
        if (!$entry instanceof Entry) {
            $this->components->error("There is no entry at index '{$index}'; choose 0 to " . ($entries->count() - 1) . '.');

            return self::FAILURE;
        }

        $this->heading('Article', $entry->url);
        $response = $this->fetch($entry->url);
        if (!$response) {
            return self::FAILURE;
        }

        $this->inspectArticle($parser->article($response, $entry->context));

        return $this->finish();
    }

    /**
     * GET a URL and report the status, returning null when it fails.
     */
    private function fetch(string $url): ?Response
    {
        /** @var Response $response */
        $response = $this->http->get($url);

        $this->detail('status', (string) $response->status());

        if (!$response->successful()) {
            $this->components->error("Received a {$response->status()} response from {$url}");

            return null;
        }

        return $response;
    }

    /**
     * Report on the entries found on the index page.
     *
     * @param Collection<array-key,Entry> $entries
     */
    private function inspectEntries(Collection $entries): void
    {
        $this->detail('entries', (string) $entries->count());

        if ($entries->isEmpty()) {
            $this->warning('The index produced no entries.');

            return;
        }

        $duplicates = $entries->pluck('key')->duplicates()->unique();
        if ($duplicates->isNotEmpty()) {
            $this->warning('Duplicate entry keys: ' . $duplicates->implode(', '));
        }

        $this->table(
            ['#', 'Key', 'URL'],
            $entries->take(5)->values()->map(fn(Entry $entry, int $i) => [$i, $entry->key, $entry->url]),
        );
    }

    /**
     * Report on the article parsed from an entry.
     */
    private function inspectArticle(Article $article): void
    {
        $summary = Str::of($article->summary ?? '')->squish()->limit(200);

        $this->detail('title', $article->title ?? '');
        $this->detail('key', $article->key);
        $this->detail('site', $article->site);
        $this->detail('author', $article->author ?? '');
        $this->detail('link', $article->link ?? '');
        $this->detail('published', $article->published_at?->toDateTimeString() ?? '');
        $this->detail('summary', (string) $summary);

        foreach (['title', 'summary', 'link'] as $field) {
            if (blank($article->{$field})) {
                $this->warning("The article has an empty {$field}.");
            }
        }

        // Plain-text summaries (like NWSL's) never carry an image, so only check HTML ones.
        $summaryIsHtml = $article->summary !== strip_tags($article->summary ?? '');
        if ($summaryIsHtml && !Str::contains($article->summary ?? '', '<img')) {
            $this->warning('The summary has no image.');
        }

        if (is_null($article->published_at)) {
            $this->warning('The article has no publication date.');
        } elseif ($article->published_at->diffInMinutes(now(), true) < self::FALLBACK_WINDOW_MINUTES) {
            $this->warning('The publication date is within ' . self::FALLBACK_WINDOW_MINUTES . ' minutes of now, so it may be a fallback.');
        }
    }

    /**
     * Print a section heading with the URL being fetched.
     */
    private function heading(string $title, string $url): void
    {
        $this->newLine();
        $this->line("<options=bold>{$title}</> " . OutputFormatter::escape($url));
    }

    /**
     * Print a labelled value, escaping any markup it contains.
     */
    private function detail(string $label, string $value): void
    {
        $this->line(sprintf('  <fg=gray>%-10s</> %s', $label, OutputFormatter::escape($value)));
    }

    /**
     * Record and print a problem.
     */
    private function warning(string $message): void
    {
        $this->warnings[] = $message;
        $this->line('  <fg=yellow>! ' . OutputFormatter::escape($message) . '</>');
    }

    /**
     * Summarise the warnings and choose the exit code.
     */
    private function finish(): int
    {
        $this->newLine();

        if ($this->warnings === []) {
            $this->components->success('No problems found.');

            return self::SUCCESS;
        }

        $this->components->warn(count($this->warnings) . ' ' . Str::plural('problem', count($this->warnings)) . ' found.');

        return self::FAILURE;
    }
}
