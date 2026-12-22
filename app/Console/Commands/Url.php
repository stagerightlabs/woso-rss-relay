<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ResolvesBaseUrl;
use Illuminate\Console\Command;
use Relay\Sites\Catalog;
use Relay\Sites\Site;

final class Url extends Command
{
    use ResolvesBaseUrl;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:url
        {site? : A site slug, or "updates"; every site when omitted}
        {--type=news : news (the relay feed, or else the site\'s own RSS), relay, rss, youtube or all}
        {--url= : The base URL for relay feeds; defaults to APP_URL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Print feed URLs';

    private const TYPES = ['news', 'relay', 'rss', 'youtube', 'all'];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        /** @var string $type */
        $type = $this->option('type');
        if (!in_array($type, self::TYPES, true)) {
            return $this->reportError("Unknown type '{$type}'. Valid types: " . implode(', ', self::TYPES));
        }

        $url = $this->requestedUrl();
        $base = $this->baseUrl($url);
        if ($base === null) {
            return $this->reportError("'{$url}' is not a valid http(s) URL.");
        }

        /** @var string|null $slug */
        $slug = $this->argument('site');

        return is_null($slug) ? $this->printAll($type, $base) : $this->printOne($slug, $type, $base);
    }

    /**
     * Print the feeds of every site that has the requested type.
     */
    private function printAll(string $type, string $base): int
    {
        foreach (Catalog::all() as $site) {
            foreach ($this->select($this->feeds($site, $base), $type) as $name => $url) {
                $this->line(implode("\t", $type === 'all' ? [$site::slug(), $name, $url] : [$site::slug(), $url]));
            }
        }

        return self::SUCCESS;
    }

    /**
     * Print the feeds of one site, or of the updates feed.
     */
    private function printOne(string $slug, string $type, string $base): int
    {
        if ($slug === 'updates') {
            $feeds = ['relay' => $base . route('updates', absolute: false)];
        } else {
            $site = Catalog::find($slug);
            if (!$site) {
                return $this->reportError("Unknown site '{$slug}'. Valid sites: updates, " . Catalog::slugs()->implode(', '));
            }
            $feeds = $this->feeds($site, $base);
        }

        $selected = $this->select($feeds, $type);
        if ($selected === []) {
            return $this->reportError("{$slug} has no {$type} feed. Available types: " . implode(', ', array_keys($feeds)));
        }

        foreach ($selected as $name => $url) {
            $this->line($type === 'all' ? "{$name}\t{$url}" : $url);
        }

        return self::SUCCESS;
    }

    /**
     * A site's feeds, keyed by type, with relay feeds on the requested base URL.
     *
     * @return array<string,string>
     */
    private function feeds(Site $site, string $base): array
    {
        return array_filter([
            'relay' => $site->relay() ? $base . route('feed', $site::slug(), false) : null,
            'rss' => $site->rss(),
            'youtube' => $site->youtube(),
        ]);
    }

    /**
     * The feeds matching the requested type.
     *
     * @param array<string,string> $feeds
     * @return array<string,string>
     */
    private function select(array $feeds, string $type): array
    {
        return match ($type) {
            'all' => $feeds,
            // What a reader would subscribe to
            'news' => array_slice(array_intersect_key($feeds, ['relay' => true, 'rss' => true]), 0, 1),
            default => array_intersect_key($feeds, [$type => true]),
        };
    }

    /**
     * Print an error to stderr, so that it is never captured as a URL.
     */
    private function reportError(string $message): int
    {
        $this->output->getErrorStyle()->writeln("<error>{$message}</error>");

        return self::FAILURE;
    }
}
