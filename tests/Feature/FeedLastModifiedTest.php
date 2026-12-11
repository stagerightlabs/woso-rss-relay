<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Relay\Article;
use Relay\Sites\Catalog;
use Tests\TestCase;

class FeedLastModifiedTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_site_feed_is_last_modified_when_its_newest_article_was_published(): void
    {
        $this->app['env'] = 'production';
        $slug = Catalog::slugs()->first();
        Article::factory()->create(['site' => $slug, 'published_at' => '2026-01-02 03:04:05']);
        Article::factory()->create(['site' => $slug, 'published_at' => '2025-06-01 00:00:00']);

        $response = $this->get("/feed/{$slug}");

        $response->assertOk();
        $this->assertSame('Fri, 02 Jan 2026 03:04:05 GMT', $response->headers->get('Last-Modified'));
    }

    public function test_a_site_feed_honours_if_modified_since(): void
    {
        $this->app['env'] = 'production';
        $slug = Catalog::slugs()->first();
        Article::factory()->create(['site' => $slug, 'published_at' => '2026-01-02 03:04:05']);

        $this->get("/feed/{$slug}", ['If-Modified-Since' => 'Fri, 02 Jan 2026 03:04:05 GMT'])
            ->assertStatus(304);
        $this->get("/feed/{$slug}", ['If-Modified-Since' => 'Thu, 01 Jan 2026 00:00:00 GMT'])
            ->assertOk();
    }

    public function test_an_empty_feed_has_no_last_modified(): void
    {
        $slug = Catalog::slugs()->first();

        $this->assertNull($this->get("/feed/{$slug}")->headers->get('Last-Modified'));
    }

    public function test_the_updates_feed_uses_the_release_date(): void
    {
        $this->app['env'] = 'production';
        config(['relay.release_date' => '2025-01-19T21:32:47+00:00']);

        $response = $this->get('/feed/updates');

        $this->assertSame('Sun, 19 Jan 2025 21:32:47 GMT', $response->headers->get('Last-Modified'));
        $this->get('/feed/updates', ['If-Modified-Since' => 'Sun, 19 Jan 2025 21:32:47 GMT'])
            ->assertStatus(304);
    }
}
