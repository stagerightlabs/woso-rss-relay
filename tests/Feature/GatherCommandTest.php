<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Tests\TestCase;

class GatherCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_fails_for_an_unknown_site()
    {
        Http::fake();

        $this->artisan('gather', ['site' => 'not-a-site'])
            ->expectsOutputToContain("Unknown site 'not-a-site'")
            ->expectsOutputToContain('portland-thorns')
            ->assertFailed();

        Http::assertNothingSent();
    }

    #[Test]
    public function it_gathers_a_single_site()
    {
        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html')),
            'www.thorns.com/news/*' => Http::response($this->stub('thorns-article.html')),
        ]);

        $this->artisan('gather', ['site' => 'portland-thorns'])->assertSuccessful();

        $this->assertSame(12, Article::where('site', 'portland-thorns')->count());
        $this->assertSame(0, Article::where('site', '!=', 'portland-thorns')->count());
    }

    #[Test]
    public function it_does_nothing_for_a_site_without_a_parser()
    {
        Http::fake();

        $this->artisan('gather', ['site' => 'denver-summit'])
            ->expectsOutputToContain('has no parser')
            ->assertSuccessful();

        Http::assertNothingSent();
    }
}
