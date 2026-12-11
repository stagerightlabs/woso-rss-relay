<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\Test;
use Relay\Sites\Catalog;
use Tests\TestCase;

class RoutesCommandTest extends TestCase
{
    private const BASE = 'https://relay.example.test';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Healthy headers for a cached, revalidating route.
     *
     * @param array<string,string> $overrides
     * @return array<string,string>
     */
    private function headers(array $overrides = []): array
    {
        return array_filter([
            'Content-Type' => 'application/rss+xml; charset=utf-8',
            'Cache-Control' => 'max-age=14400, public, stale-while-revalidate=86400',
            'ETag' => 'W/"abc"',
            'Last-Modified' => 'Fri, 02 Jan 2026 03:04:05 GMT',
            'CF-Cache-Status' => 'HIT',
            'CF-Ray' => 'abc123-PDX',
            ...$overrides,
        ], fn($value) => $value !== '');
    }

    /**
     * Fake every request: MISS first, then the given headers, then a 304 to a conditional request.
     *
     * @param array<string,string> $second
     */
    private function fakeHealthy(array $second = [], int $conditional = 304, int $status = 200): void
    {
        $seen = [];

        Http::fake(function (Request $request) use (&$seen, $second, $conditional, $status) {
            $url = $request->url();
            $seen[$url] = ($seen[$url] ?? 0) + 1;

            if ($request->hasHeader('If-None-Match')) {
                return Http::response('', $conditional, $this->headers());
            }

            return $seen[$url] === 1
                ? Http::response('<feed><entry/></feed>', $status, $this->headers([...$second, 'CF-Cache-Status' => 'MISS']))
                : Http::response('<feed><entry/></feed>', $status, $this->headers($second));
        });
    }

    #[Test]
    public function it_reports_a_healthy_route(): void
    {
        $this->fakeHealthy();
        $slug = (string) Catalog::slugs()->first();

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => $slug])
            ->expectsOutputToContain(self::BASE . "/feed/{$slug}")
            ->expectsOutputToContain('MISS -> HIT')
            ->expectsOutputToContain('Second request: HIT 1')
            ->expectsOutputToContain('No problems found.')
            ->assertSuccessful();
    }

    #[Test]
    public function it_probes_every_page_and_feed_by_default(): void
    {
        $this->fakeHealthy();

        $this->artisan('relay:routes', ['--url' => self::BASE . '/'])->assertSuccessful();

        $expected = 3 + Catalog::slugs()->count();
        Http::assertSentCount($expected * 3);
        Http::assertSent(fn(Request $request) => $request->url() === self::BASE . '/');
        Http::assertSent(fn(Request $request) => $request->url() === self::BASE . '/feed/updates');
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('problems')]
    public function it_warns_about_cache_problems(array $second, string $message): void
    {
        $this->fakeHealthy($second);

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => Catalog::slugs()->first()])
            ->expectsOutputToContain($message)
            ->assertFailed();
    }

    /**
     * @return array<string,array{array<string,string>,string}>
     */
    public static function problems(): array
    {
        return [
            'missing Cache-Control' => [['Cache-Control' => ''], 'There is no Cache-Control header.'],
            'private Cache-Control' => [['Cache-Control' => 'private'], 'Cache-Control is not public'],
            'cookie' => [['Set-Cookie' => 'a=b'], 'A Set-Cookie header is present'],
            'no stale directive' => [['Cache-Control' => 'public, max-age=14400'], 'no stale-while-revalidate'],
            'no Last-Modified' => [['Last-Modified' => ''], 'There is no Last-Modified header'],
            'dynamic' => [['CF-Cache-Status' => 'DYNAMIC'], 'The second request was DYNAMIC, expected HIT.'],
            'no cloudflare' => [['CF-Cache-Status' => ''], 'There is no CF-Cache-Status header'],
        ];
    }

    #[Test]
    public function it_warns_when_a_conditional_request_is_not_a_304(): void
    {
        $this->fakeHealthy(conditional: 200);

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => Catalog::slugs()->first()])
            ->expectsOutputToContain('A conditional request returned 200 instead of 304.')
            ->assertFailed();
    }

    #[Test]
    public function it_warns_when_there_is_no_etag_or_charset(): void
    {
        Http::fake(fn() => Http::response('<feed/>', 200, [
            'Content-Type' => 'text/xml',
            'Cache-Control' => 'public, max-age=60',
            'CF-Cache-Status' => 'HIT',
        ]));

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => Catalog::slugs()->first()])
            ->expectsOutputToContain('There is no ETag')
            ->expectsOutputToContain('Content-Type has no charset: text/xml')
            ->assertFailed();
    }

    #[Test]
    public function html_pages_are_not_expected_to_have_an_etag_or_last_modified(): void
    {
        Http::fake(fn() => Http::response('<html><entry/></html>', 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'public, max-age=14400',
            'CF-Cache-Status' => 'HIT',
        ]));

        // Each feed (the site feeds and /feed/updates) lacks three headers; the two pages add no warnings.
        $this->artisan('relay:routes', ['--url' => self::BASE])
            ->expectsOutputToContain(((Catalog::slugs()->count() + 1) * 3) . ' problems found.')
            ->assertFailed();
    }

    #[Test]
    public function an_empty_feed_is_not_expected_to_have_last_modified(): void
    {
        Http::fake(fn(Request $request) => Http::response('<feed/>', $request->hasHeader('If-None-Match') ? 304 : 200, $this->headers(['Last-Modified' => ''])));

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => Catalog::slugs()->first()])
            ->expectsOutputToContain('No problems found.')
            ->assertSuccessful();
    }

    #[Test]
    public function it_can_purge_the_cache_first(): void
    {
        config([
            'app.url' => self::BASE,
            'services.cloudflare.zone_id' => 'zone123',
            'services.cloudflare.purge_token' => 'secret',
        ]);
        $purge = 'https://api.cloudflare.com/client/v4/zones/zone123/purge_cache';
        Http::fake([
            $purge => Http::response(['success' => true]),
            '*' => fn(Request $request) => Http::response('<feed/>', $request->hasHeader('If-None-Match') ? 304 : 200, $this->headers()),
        ]);

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => Catalog::slugs()->first(), '--purge-first' => true])
            ->expectsOutputToContain('Purged Cloudflare cache')
            ->assertSuccessful();

        Http::assertSent(fn(Request $request) => $request->url() === $purge);
    }

    #[Test]
    public function it_stops_when_the_purge_fails(): void
    {
        config([
            'app.url' => self::BASE,
            'services.cloudflare.zone_id' => 'zone123',
            'services.cloudflare.purge_token' => 'secret',
        ]);
        Sleep::fake();
        Http::fake(['*' => Http::response(['success' => false], 403)]);

        $this->artisan('relay:routes', ['--url' => self::BASE, '--purge-first' => true])->assertFailed();

        // Only the purge attempts were sent; no route was probed.
        Http::assertNotSent(fn(Request $request) => !str_contains($request->url(), 'api.cloudflare.com'));
    }

    #[Test]
    public function it_reports_a_cloudflare_block(): void
    {
        Http::fake(fn() => Http::response('Forbidden', 403, ['CF-Ray' => 'abc123-PDX']));

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => Catalog::slugs()->first()])
            ->expectsOutputToContain('Cloudflare blocked the request with a 403')
            ->assertFailed();
    }

    #[Test]
    public function it_reports_other_failures_and_redirects(): void
    {
        $this->fakeHealthy(status: 301);

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => Catalog::slugs()->first()])
            ->expectsOutputToContain('Received a 301 response.')
            ->assertFailed();
    }

    #[Test]
    public function it_continues_after_a_connection_failure(): void
    {
        $seen = 0;
        Http::fake(function (Request $request) use (&$seen) {
            if ($request->url() === self::BASE . '/') {
                throw new ConnectionException('timed out');
            }
            $seen++;

            return Http::response('<feed/>', 200, $this->headers());
        });

        $this->artisan('relay:routes', ['--url' => self::BASE])
            ->expectsOutputToContain('Could not reach ' . self::BASE . '/: timed out')
            ->assertFailed();

        $this->assertGreaterThan(0, $seen);
    }

    #[Test]
    public function it_fails_for_an_unknown_site_without_requesting_anything(): void
    {
        Http::fake();

        $this->artisan('relay:routes', ['--url' => self::BASE, '--site' => 'nope'])
            ->expectsOutputToContain("Unknown site 'nope'.")
            ->assertFailed();

        Http::assertNothingSent();
    }

    #[Test]
    public function it_fails_for_an_invalid_url(): void
    {
        Http::fake();

        $this->artisan('relay:routes', ['--url' => 'not a url'])
            ->expectsOutputToContain('is not a valid http(s) URL.')
            ->assertFailed();

        Http::assertNothingSent();
    }
}
