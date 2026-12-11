<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class PurgeCloudflareCacheTest extends TestCase
{
    private const ENDPOINT = 'https://api.cloudflare.com/client/v4/zones/zone123/purge_cache';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'app.url' => 'https://relay.stagerightlabs.com',
            'services.cloudflare.zone_id' => 'zone123',
            'services.cloudflare.purge_token' => 'secret-token',
        ]);
    }

    public function test_it_purges_the_app_hostname(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['success' => true, 'errors' => [], 'result' => []])]);

        $this->artisan('cloudflare:purge')
            ->expectsOutputToContain('Purged Cloudflare cache for relay.stagerightlabs.com')
            ->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn(Request $request) => $request->method() === 'POST'
            && $request->url() === self::ENDPOINT
            && $request->body() === '{"hosts":["relay.stagerightlabs.com"]}'
            && $request->hasHeader('Authorization', 'Bearer secret-token'));
    }

    public function test_it_skips_the_purge_without_a_zone_id(): void
    {
        Http::fake();
        config(['services.cloudflare.zone_id' => null]);

        $this->artisan('cloudflare:purge')
            ->expectsOutputToContain('skipping cache purge')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_it_skips_the_purge_without_a_token(): void
    {
        Http::fake();
        config(['services.cloudflare.purge_token' => '']);

        $this->artisan('cloudflare:purge')
            ->expectsOutputToContain('skipping cache purge')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_it_fails_on_an_error_status(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['success' => false], 403)]);

        $this->artisan('cloudflare:purge')->assertFailed();
    }

    public function test_it_fails_on_a_server_error(): void
    {
        Http::fake([self::ENDPOINT => Http::response('', 500)]);

        $this->artisan('cloudflare:purge')->assertFailed();
    }

    public function test_it_fails_when_cloudflare_reports_no_success(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['success' => false, 'errors' => [['code' => 1000]]])]);

        $this->artisan('cloudflare:purge')->assertFailed();
    }

    public function test_it_retries_once_after_a_failure(): void
    {
        Sleep::fake();
        Http::fake([self::ENDPOINT => Http::sequence()
            ->push('', 502)
            ->push(['success' => true])]);

        $this->artisan('cloudflare:purge')->assertSuccessful();

        Http::assertSentCount(2);
    }

    public function test_it_purges_specific_paths(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['success' => true])]);

        $this->artisan('cloudflare:purge', ['paths' => ['/feed/updates', 'feed/foo']])
            ->expectsOutputToContain('Purged 2 paths')
            ->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn(Request $request) => $request->data() === ['files' => [
            'https://relay.stagerightlabs.com/feed/updates',
            'https://relay.stagerightlabs.com/feed/foo',
        ]]);
    }

    public function test_it_splits_large_path_lists_into_batches(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['success' => true])]);

        $paths = array_map(fn(int $i) => "/feed/site-{$i}", range(1, 31));

        $this->artisan('cloudflare:purge', ['paths' => $paths])->assertSuccessful();

        Http::assertSentCount(2);
    }

    public function test_the_gather_is_followed_by_a_feed_purge(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['success' => true])]);

        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->first(fn($e) => str_contains($e->command, 'gather'));

        $this->assertNotNull($event);
        $event->callAfterCallbacks($this->app);

        Http::assertSent(fn(Request $request) => in_array(
            'https://relay.stagerightlabs.com/feed/updates',
            $request->data()['files'] ?? [],
            true,
        ));
    }
}
