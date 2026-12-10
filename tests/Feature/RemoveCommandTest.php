<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Tests\TestCase;

class RemoveCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_requires_a_filter()
    {
        Article::factory()->create();

        $this->artisan('relay:remove', ['site' => 'portland-thorns'])
            ->expectsOutputToContain('Choose which articles to remove')
            ->assertFailed();

        $this->assertSame(1, Article::count());
    }

    #[Test]
    public function it_fails_for_an_unknown_site()
    {
        $this->artisan('relay:remove', ['site' => 'not-a-site', '--all' => true])
            ->expectsOutputToContain("Unknown site 'not-a-site'")
            ->assertFailed();
    }

    #[Test]
    public function a_dry_run_removes_nothing()
    {
        Article::factory()->create(['key' => 'broken', 'title' => '']);

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--empty-title' => true, '--dry-run' => true])
            ->expectsOutputToContain('broken')
            ->expectsOutputToContain('Dry run: 1 article would be removed')
            ->assertSuccessful();

        $this->assertSame(1, Article::count());
    }

    #[Test]
    public function it_removes_articles_by_key()
    {
        Article::factory()->create(['key' => 'first']);
        Article::factory()->create(['key' => 'second']);
        Article::factory()->create(['key' => 'third']);

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--key' => ['first', 'third']])
            ->expectsConfirmation('Remove 2 articles from Portland Thorns?', 'yes')
            ->assertSuccessful();

        $this->assertSame(['second'], Article::pluck('key')->all());
    }

    #[Test]
    public function it_removes_articles_with_an_empty_title()
    {
        Article::factory()->create(['key' => 'null-title', 'title' => null]);
        Article::factory()->create(['key' => 'blank-title', 'title' => '  ']);
        Article::factory()->create(['key' => 'good']);

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--empty-title' => true])
            ->expectsConfirmation('Remove 2 articles from Portland Thorns?', 'yes')
            ->assertSuccessful();

        $this->assertSame(['good'], Article::pluck('key')->all());
    }

    #[Test]
    public function it_removes_articles_whose_date_fell_back()
    {
        $this->travelTo(now()->startOfMinute());
        Article::factory()->create(['key' => 'fallback', 'published_at' => now()]);
        Article::factory()->create(['key' => 'fallback-seconds-later', 'published_at' => now()->addSeconds(30)]);
        Article::factory()->create(['key' => 'real', 'published_at' => now()->subDays(3)]);
        Article::factory()->create(['key' => 'no-date', 'published_at' => null]);

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--date-fallback' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertEqualsCanonicalizing(['real', 'no-date'], Article::pluck('key')->all());
    }

    #[Test]
    public function it_removes_every_article_for_the_site()
    {
        Article::factory()->count(3)->create();

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--all' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(0, Article::count());
    }

    #[Test]
    public function it_never_touches_other_sites()
    {
        Article::factory()->create(['key' => 'thorns', 'title' => '']);
        Article::factory()->create(['key' => 'gotham', 'title' => '', 'site' => 'gotham']);

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--empty-title' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(['gotham'], Article::pluck('key')->all());

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--all' => true, '--force' => true])
            ->expectsOutputToContain('No matching articles')
            ->assertSuccessful();

        $this->assertSame(['gotham'], Article::pluck('key')->all());
    }

    #[Test]
    public function declining_the_confirmation_removes_nothing()
    {
        Article::factory()->create();

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--all' => true])
            ->expectsConfirmation('Remove 1 article from Portland Thorns?', 'no')
            ->expectsOutputToContain('Nothing was removed')
            ->assertSuccessful();

        $this->assertSame(1, Article::count());
    }

    #[Test]
    public function it_reminds_you_to_gather_and_purge()
    {
        Article::factory()->create();

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--all' => true, '--force' => true])
            ->expectsOutputToContain('gather portland-thorns')
            ->expectsOutputToContain('cloudflare:purge')
            ->assertSuccessful();
    }

    #[Test]
    public function it_can_gather_the_site_afterwards()
    {
        Http::fake(['www.thorns.com/*' => Http::response('<html><body></body></html>')]);
        Article::factory()->create();

        $this->artisan('relay:remove', ['site' => 'portland-thorns', '--all' => true, '--force' => true, '--gather' => true])
            ->assertSuccessful();

        Http::assertSent(fn($request) => $request->url() === 'https://www.thorns.com/news?mediatype=Articles');
        $this->assertSame(0, Article::count());
    }
}
