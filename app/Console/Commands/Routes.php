<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ReportsProblems;
use App\Console\Concerns\ResolvesSite;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Relay\Sites\Catalog;

final class Routes extends Command
{
    use ReportsProblems;
    use ResolvesSite;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:routes
        {--url= : The base URL to probe; defaults to APP_URL}
        {--site= : Only probe the feed for this site slug}
        {--purge-first : Purge the Cloudflare cache for this app before probing, to check the MISS to HIT path}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Request the public routes and report their cache headers and how Cloudflare treats them (cache headers are only sent in production)';

    /**
     * Paths that are always probed.
     *
     * @var list<string>
     */
    private const PAGES = ['/', '/about', '/feed/updates'];

    /**
     * How many times each cache status was seen on the second request.
     *
     * @var Collection<int,string>
     */
    private Collection $statuses;

    public function __construct(private Factory $http)
    {
        parent::__construct();

        $this->statuses = new Collection();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $base = $this->baseUrl();
        if ($base === null) {
            return self::FAILURE;
        }

        $paths = $this->paths();
        if ($paths === null) {
            return self::FAILURE;
        }

        if ($this->option('purge-first') && $this->call('cloudflare:purge') !== self::SUCCESS) {
            return self::FAILURE;
        }

        foreach ($paths as $path) {
            $this->probe($base, $path);
        }

        $this->newLine();
        $this->line('  <fg=gray>Second request:</> ' . $this->statuses->countBy()->map(
            fn(int $count, string $status) => "{$status} {$count}",
        )->implode(', '));

        return $this->finish();
    }

    /**
     * Resolve and validate the base URL.
     */
    private function baseUrl(): ?string
    {
        $url = $this->option('url');
        $url = is_string($url) && $url !== '' ? $url : (string) config('app.url');

        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        if (!in_array($scheme, ['http', 'https'], true) || !is_string($host) || $host === '') {
            $this->components->error("'{$url}' is not a valid http(s) URL.");

            return null;
        }

        return rtrim($url, '/');
    }

    /**
     * The paths to probe, or null when the requested site is unknown.
     *
     * @return list<string>|null
     */
    private function paths(): ?array
    {
        $slug = $this->option('site');
        if (is_string($slug) && $slug !== '') {
            $site = $this->resolveSite($slug);

            return $site ? ["/feed/{$site->slug()}"] : null;
        }

        return [
            ...self::PAGES,
            ...Catalog::slugs()->map(fn(string $slug) => "/feed/{$slug}")->values()->all(),
        ];
    }

    /**
     * Request a route cold, again for the cache, and conditionally for a 304.
     */
    private function probe(string $base, string $path): void
    {
        $url = $base . $path;
        $this->heading('GET', $url);

        try {
            $first = $this->request()->get($url);
            $second = $this->request()->get($url);
            $etag = $first->header('ETag');
            $third = $etag !== '' ? $this->request()->withHeaders(['If-None-Match' => $etag])->get($url) : null;
        } catch (ConnectionException $e) {
            $this->warning("Could not reach {$url}: {$e->getMessage()}");

            return;
        }

        $cache = $second->header('CF-Cache-Status');
        $this->statuses->push($cache !== '' ? strtoupper($cache) : 'NONE');

        $this->detail('status', (string) $first->status());
        $this->detail('type', $first->header('Content-Type'));
        $this->detail('size', strlen($first->body()) . ' bytes');
        $this->detail('cache', $first->header('Cache-Control'));
        $this->detail('etag', $etag);
        $this->detail('modified', $first->header('Last-Modified'));
        $this->detail('vary', $first->header('Vary'));
        $this->detail('cf-cache', ($first->header('CF-Cache-Status') ?: '-') . ' -> ' . ($cache ?: '-'));
        $this->detail('age', $second->header('Age'));
        $this->detail('cf-ray', $first->header('CF-Ray'));

        $this->check($path, $first, $second, $third);
    }

    /**
     * A request that reports redirects and failures rather than following them.
     */
    private function request(): PendingRequest
    {
        /** @var PendingRequest $request */
        $request = $this->http->withUserAgent('relay-routes');

        return $request->withoutRedirecting()->timeout(10);
    }

    /**
     * Raise a warning for everything that would stop the route being cached well.
     */
    private function check(string $path, Response $first, Response $second, ?Response $third): void
    {
        if ($first->status() !== 200) {
            $blocked = $first->status() === 403 && $first->header('CF-Ray') !== '' && $first->header('Cache-Control') === '';
            $this->warning($blocked
                ? 'Cloudflare blocked the request with a 403; check the Relay Allowlist WAF rule.'
                : "Received a {$first->status()} response.");

            return;
        }

        $control = $first->header('Cache-Control');
        if ($control === '') {
            $this->warning('There is no Cache-Control header.');
        } elseif (!str_contains($control, 'public')) {
            $this->warning("Cache-Control is not public: {$control}");
        }

        $isFeed = str_starts_with($path, '/feed/');
        if ($isFeed && !str_contains($control, 'stale-while-revalidate')) {
            $this->warning('Cache-Control has no stale-while-revalidate directive.');
        }

        if ($first->header('Set-Cookie') !== '' || $second->header('Set-Cookie') !== '') {
            $this->warning('A Set-Cookie header is present, so Cloudflare will not cache the response.');
        }

        $type = $first->header('Content-Type');
        if ($type === '' || !str_contains(strtolower($type), 'charset=')) {
            $this->warning($type === '' ? 'There is no Content-Type header.' : "Content-Type has no charset: {$type}");
        }

        // A feed with no entries has no publication date to report.
        if ($isFeed && $first->header('Last-Modified') === '' && str_contains($first->body(), '<entry')) {
            $this->warning('There is no Last-Modified header, so readers cannot use If-Modified-Since.');
        }

        // Cloudflare strips the ETag from compressed HTML, so only feeds are expected to have one.
        if ($third === null) {
            if ($isFeed) {
                $this->warning('There is no ETag, so clients cannot revalidate.');
            }
        } elseif ($third->status() !== 304) {
            $this->warning("A conditional request returned {$third->status()} instead of 304.");
        }

        $cache = $second->header('CF-Cache-Status');
        if ($cache === '') {
            $this->warning('There is no CF-Cache-Status header; is the host behind Cloudflare?');
        } elseif (strtoupper($cache) !== 'HIT') {
            $this->warning("The second request was {$cache}, expected HIT.");
        }
    }
}
