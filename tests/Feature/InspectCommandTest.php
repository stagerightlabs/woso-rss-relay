<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Tests\TestCase;

class InspectCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_reports_a_healthy_site()
    {
        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html')),
            'www.thorns.com/news/portland-thorns-announce-end-of-season-roster-decisions' => Http::response($this->stub('thorns-article.html')),
        ]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns'])
            ->expectsOutputToContain('entries    12')
            ->expectsOutputToContain('Portland Thorns Announce End of Season Roster Decisions')
            ->expectsOutputToContain('2026-12-04')
            ->expectsOutputToContain('No problems found.')
            ->doesntExpectOutputToContain('!')
            ->assertSuccessful();

        Http::assertSentCount(2);
    }

    #[Test]
    public function it_flags_an_article_without_a_title()
    {
        $article = str_replace(['<h1', '</h1>'], ['<h2', '</h2>'], $this->stub('thorns-article.html'));

        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html')),
            'www.thorns.com/news/*' => Http::response($article),
        ]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns'])
            ->expectsOutputToContain('The article has an empty title.')
            ->assertFailed();
    }

    #[Test]
    public function it_flags_an_index_with_no_entries()
    {
        Http::fake(['www.thorns.com/*' => Http::response('<html><body></body></html>')]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns'])
            ->expectsOutputToContain('The index produced no entries.')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    #[Test]
    public function it_fetches_the_chosen_entry()
    {
        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html')),
            'www.thorns.com/news/*' => Http::response($this->stub('thorns-article.html')),
        ]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns', '--entry' => 1])->assertSuccessful();

        Http::assertSent(fn($request) => $request->url() !== 'https://www.thorns.com/news/portland-thorns-announce-end-of-season-roster-decisions'
            && str_starts_with($request->url(), 'https://www.thorns.com/news/'));
    }

    #[Test]
    public function it_fails_for_an_entry_out_of_range()
    {
        Http::fake(['www.thorns.com/news?*' => Http::response($this->stub('thorns.html'))]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns', '--entry' => 99])
            ->expectsOutputToContain('There is no entry at index')
            ->assertFailed();
    }

    #[Test]
    public function it_fails_on_an_error_response()
    {
        Http::fake(['www.thorns.com/*' => Http::response('', 503)]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns'])
            ->expectsOutputToContain('Received a 503 response')
            ->assertFailed();
    }

    #[Test]
    public function it_fails_for_a_site_without_a_parser()
    {
        Http::fake();

        $this->artisan('relay:inspect', ['site' => 'bayfc'])
            ->expectsOutputToContain('has no parser')
            ->assertFailed();

        Http::assertNothingSent();
    }

    #[Test]
    public function it_does_not_save_anything()
    {
        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html')),
            'www.thorns.com/news/*' => Http::response($this->stub('thorns-article.html')),
        ]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns'])->assertSuccessful();

        $this->assertSame(0, Article::count());
    }

    #[Test]
    public function it_flags_an_html_summary_without_an_image()
    {
        $article = str_replace('background-photo', 'no-photo', $this->stub('thorns-article.html'));

        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html')),
            'www.thorns.com/news/*' => Http::response($article),
        ]);

        $this->artisan('relay:inspect', ['site' => 'portland-thorns'])
            ->expectsOutputToContain('The summary has no image.')
            ->assertFailed();
    }

    #[Test]
    public function it_flags_an_article_without_a_thumbnail()
    {
        Http::fake([
            'dapi.nwslsoccer.com/v2/content/en-us/sel-latest-news' => Http::response($this->stub('nwsl.json')),
            'dapi.nwslsoccer.com/*' => Http::response(
                ['thumbnail' => null] + json_decode($this->stub('nwsl-article.json'), true),
            ),
        ]);

        $this->artisan('relay:inspect', ['site' => 'nwsl'])
            ->expectsOutputToContain('The summary has no image.')
            ->assertFailed();
    }
}
