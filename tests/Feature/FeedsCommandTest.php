<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FeedsCommandTest extends TestCase
{
    private const RSS = 'https://bayfc.com/feed/';

    private const YOUTUBE = 'https://www.youtube.com/feeds/videos.xml?channel_id=UCsvLm5gNt-FuISeIS0S3AEg';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo('2026-12-10 12:00:00');
    }

    #[Test]
    public function it_checks_rss_and_atom_feeds()
    {
        Http::fake([
            self::RSS => Http::response($this->rss('Thu, 10 Dec 2026 18:07:43 +0000', 'Wed, 09 Dec 2026 10:00:00 +0000')),
            self::YOUTUBE => Http::response($this->atom('2026-11-24T18:25:22+00:00')),
        ]);

        $this->assertSame(0, Artisan::call('relay:feeds', ['site' => 'bayfc']));
        $output = Artisan::output();

        $this->assertMatchesRegularExpression('/\|\s+bayfc\s+\|\s+rss\s+\|\s+200\s+\|\s+2\s+\|\s+2026-12-10\s+\|\s+ok\s+\|/', $output);
        $this->assertMatchesRegularExpression('/\|\s+bayfc\s+\|\s+youtube\s+\|\s+200\s+\|\s+1\s+\|\s+2026-11-24\s+\|\s+ok\s+\|/', $output);
        $this->assertStringContainsString('2 feeds are up', $output);
    }

    #[Test]
    public function it_fails_on_an_error_response()
    {
        Http::fake([
            self::RSS => Http::response('', 404),
            self::YOUTUBE => Http::response($this->atom('2026-12-01T00:00:00+00:00')),
        ]);

        $this->artisan('relay:feeds', ['site' => 'bayfc'])
            ->expectsOutputToContain('http error')
            ->expectsOutputToContain('1 failed')
            ->assertFailed();
    }

    #[Test]
    public function it_fails_on_a_body_that_is_not_xml()
    {
        Http::fake([
            self::RSS => Http::response('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><br></body></html>'),
            self::YOUTUBE => Http::response($this->atom('2026-12-01T00:00:00+00:00')),
        ]);

        $this->artisan('relay:feeds', ['site' => 'bayfc'])
            ->expectsOutputToContain('invalid xml')
            ->assertFailed();
    }

    #[Test]
    public function it_fails_on_xml_that_is_not_a_feed()
    {
        Http::fake([
            self::RSS => Http::response('<html><body><p>News</p></body></html>'),
            self::YOUTUBE => Http::response($this->atom('2026-12-01T00:00:00+00:00')),
        ]);

        $this->artisan('relay:feeds', ['site' => 'bayfc'])
            ->expectsOutputToContain('not a feed')
            ->assertFailed();
    }

    #[Test]
    public function it_fails_on_a_feed_with_no_items()
    {
        Http::fake([
            self::RSS => Http::response($this->rss()),
            self::YOUTUBE => Http::response($this->atom('2026-12-01T00:00:00+00:00')),
        ]);

        $this->artisan('relay:feeds', ['site' => 'bayfc'])
            ->expectsOutputToContain('no items')
            ->assertFailed();
    }

    #[Test]
    public function it_fails_when_a_feed_is_unreachable()
    {
        Http::fake([
            self::RSS => Http::failedConnection(),
            self::YOUTUBE => Http::response($this->atom('2026-12-01T00:00:00+00:00')),
        ]);

        $this->artisan('relay:feeds', ['site' => 'bayfc'])
            ->expectsOutputToContain('unreachable')
            ->assertFailed();
    }

    #[Test]
    public function it_marks_stale_feeds_without_failing()
    {
        Http::fake([
            self::RSS => Http::response($this->rss('Thu, 10 Dec 2026 08:00:00 +0000')),
            self::YOUTUBE => Http::response($this->atom('2026-10-01T00:00:00+00:00')),
        ]);

        $this->artisan('relay:feeds', ['site' => 'bayfc'])
            ->expectsOutputToContain('stale')
            ->expectsOutputToContain('1 stale (newest item older than 30 days)')
            ->assertSuccessful();

        $this->artisan('relay:feeds', ['site' => 'bayfc', '--stale' => 90])
            ->doesntExpectOutputToContain('stale')
            ->assertSuccessful();
    }

    #[Test]
    public function it_checks_every_site_by_default()
    {
        Http::fake(['*' => Http::response($this->atom('2026-12-01T00:00:00+00:00'))]);

        $this->artisan('relay:feeds')
            ->expectsOutputToContain('portland-thorns')
            ->expectsOutputToContain('denver-summit')
            ->assertSuccessful();

        Http::assertSent(fn($request) => $request->url() === self::RSS);
    }

    #[Test]
    public function it_fails_for_an_unknown_site()
    {
        Http::fake();

        $this->artisan('relay:feeds', ['site' => 'not-a-site'])
            ->expectsOutputToContain("Unknown site 'not-a-site'")
            ->assertFailed();

        Http::assertNothingSent();
    }

    /**
     * An RSS 2.0 feed with one item per publication date.
     */
    private function rss(string ...$dates): string
    {
        $items = implode('', array_map(
            fn($date) => "<item><title>Story</title><pubDate>{$date}</pubDate></item>",
            $dates,
        ));

        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel><title>Bay FC</title>{$items}</channel></rss>
        XML;
    }

    /**
     * An Atom feed, shaped like YouTube's, with one entry per publication date.
     */
    private function atom(string ...$dates): string
    {
        $entries = implode('', array_map(
            fn($date) => "<entry><title>Video</title><published>{$date}</published></entry>",
            $dates,
        ));

        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom"><title>Bay FC</title><published>2023-04-05T19:30:48+00:00</published>{$entries}</feed>
        XML;
    }
}
