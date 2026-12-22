<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class StaticRoutesTest extends TestCase
{
    public function test_the_about_page_links_to_the_issue_forms(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertSee('href="https://github.com/stagerightlabs/woso-rss-relay/issues/new/choose"', false);
    }

    public function test_static_routes_do_not_use_the_session(): void
    {
        $this->get('/about')->assertOk()->assertCookieMissing('laravel_session');
    }

    public function test_production_responses_are_publicly_cacheable_with_an_etag(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('/about');

        $response->assertOk();
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=14400', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('stale-while-revalidate=86400', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('stale-if-error=86400', $response->headers->get('Cache-Control'));
        $this->assertNotNull($response->headers->get('ETag'));
    }

    public function test_matching_etag_returns_not_modified(): void
    {
        $this->app['env'] = 'production';

        $etag = $this->get('/about')->headers->get('ETag');

        $this->get('/about', ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_production_html_pages_have_stable_etags_with_real_vite_tags(): void
    {
        $this->app['env'] = 'production';
        $this->app->usePublicPath(base_path('tests/stubs/public'));
        $this->withVite();

        foreach (['/', '/about'] as $uri) {
            $first = $this->get($uri)->assertOk();
            $second = $this->get($uri)->assertOk();

            $etag = $first->headers->get('ETag');
            $this->assertNotNull($etag);
            $this->assertSame($etag, $second->headers->get('ETag'), "ETag for {$uri} changed between requests");

            $this->get($uri, ['If-None-Match' => $etag])->assertStatus(304);

            $this->assertStringContainsString('assets/app-stub.css', $first->getContent());
            $this->assertStringNotContainsString('nonce=', $first->getContent());
        }
    }

    public function test_production_responses_include_security_headers(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('/about')
            ->assertHeader('Strict-Transport-Security')
            ->assertHeader('Content-Security-Policy')
            ->assertHeader('Referrer-Policy');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('seline', $csp);
        $this->assertStringNotContainsString("'nonce-", $csp);
        $this->assertStringNotContainsString("'strict-dynamic'", $csp);
        $this->assertStringContainsString('https://static.cloudflareinsights.com', $csp);

        $permissions = $response->headers->get('Permissions-Policy');
        $this->assertNotNull($permissions);
        foreach ([
            'ambient-light-sensor',
            'battery',
            'document-domain',
            'execution-while-not-rendered',
            'execution-while-out-of-viewport',
            'navigation-override',
        ] as $feature) {
            $this->assertStringNotContainsString("{$feature}=", $permissions);
        }
    }

    public function test_production_pages_do_not_load_seline(): void
    {
        $this->app['env'] = 'production';

        $this->get('/')->assertOk()->assertDontSee('seline');
    }

    public function test_non_production_responses_are_not_publicly_cached(): void
    {
        $response = $this->get('/about');

        $this->assertStringNotContainsString('public', $response->headers->get('Cache-Control'));
    }

    public function test_unsuccessful_responses_are_not_cached(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('/feed/not-a-real-site');

        $this->assertStringNotContainsString('max-age=14400', (string) $response->headers->get('Cache-Control'));
    }

    public function test_unknown_feeds_are_cached_briefly(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('/feed/not-a-real-site');

        $response->assertNotFound();
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=60', $response->headers->get('Cache-Control'));
    }
}
