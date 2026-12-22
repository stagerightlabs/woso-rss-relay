<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\AddsQuietSite;
use Tests\TestCase;

class UrlCommandTest extends TestCase
{
    use AddsQuietSite;

    private const BASE = 'https://relay.example.test';

    private const RSS = 'https://bayfc.com/feed/';

    private const YOUTUBE = 'https://www.youtube.com/feeds/videos.xml?channel_id=UCsvLm5gNt-FuISeIS0S3AEg';

    /**
     * @param array<string,string> $parameters
     */
    private function runUrl(array $parameters, int $exit = 0): string
    {
        $this->assertSame($exit, Artisan::call('relay:url', ['--url' => self::BASE, ...$parameters]));

        return Artisan::output();
    }

    #[Test]
    public function it_prints_only_the_relay_url(): void
    {
        $this->assertSame(self::BASE . "/feed/portland-thorns\n", $this->runUrl(['site' => 'portland-thorns']));
    }

    #[Test]
    public function news_falls_back_to_the_sites_own_rss(): void
    {
        $this->assertSame(self::RSS . "\n", $this->runUrl(['site' => 'bayfc']));
    }

    #[Test]
    public function it_defaults_to_the_app_url(): void
    {
        config(['app.url' => 'https://configured.example.test']);

        Artisan::call('relay:url', ['site' => 'portland-thorns']);

        $this->assertSame("https://configured.example.test/feed/portland-thorns\n", Artisan::output());
    }

    #[Test]
    public function it_prints_a_youtube_url(): void
    {
        $this->assertSame(self::YOUTUBE . "\n", $this->runUrl(['site' => 'bayfc', '--type' => 'youtube']));
    }

    #[Test]
    public function it_prints_every_type_for_a_site(): void
    {
        $this->assertSame(
            "rss\t" . self::RSS . "\nyoutube\t" . self::YOUTUBE . "\n",
            $this->runUrl(['site' => 'bayfc', '--type' => 'all']),
        );
    }

    #[Test]
    public function it_lists_news_feeds_for_every_site_that_has_one(): void
    {
        $output = $this->runUrl([]);

        $this->assertStringContainsString("portland-thorns\t" . self::BASE . "/feed/portland-thorns\n", $output);
        $this->assertStringContainsString("bayfc\t" . self::RSS . "\n", $output);
        $this->assertStringNotContainsString('quiet-club', $output);
    }

    #[Test]
    public function it_lists_youtube_feeds_for_every_site(): void
    {
        $output = $this->runUrl(['--type' => 'youtube']);

        $this->assertStringContainsString("bayfc\t" . self::YOUTUBE . "\n", $output);
        $this->assertStringContainsString("quiet-club\thttps://www.youtube.com/", $output);
    }

    #[Test]
    public function it_lists_every_type_for_every_site(): void
    {
        $this->assertStringContainsString("bayfc\tyoutube\t" . self::YOUTUBE . "\n", $this->runUrl(['--type' => 'all']));
    }

    #[Test]
    public function it_prints_the_updates_feed(): void
    {
        $this->assertSame(self::BASE . "/feed/updates\n", $this->runUrl(['site' => 'updates']));
    }

    #[Test]
    public function it_trims_a_trailing_slash_from_the_base_url(): void
    {
        Artisan::call('relay:url', ['site' => 'portland-thorns', '--url' => self::BASE . '/']);

        $this->assertSame(self::BASE . "/feed/portland-thorns\n", Artisan::output());
    }

    /**
     * @param array<string,string> $parameters
     */
    #[Test]
    #[DataProvider('failures')]
    public function it_fails_with_a_message(array $parameters, string $message): void
    {
        $this->assertStringContainsString($message, $this->runUrl($parameters, 1));
    }

    /**
     * @return array<string,array{array<string,string>,string}>
     */
    public static function failures(): array
    {
        return [
            'no news feed' => [['site' => 'quiet-club'], 'quiet-club has no news feed. Available types: youtube'],
            'updates has no youtube' => [['site' => 'updates', '--type' => 'youtube'], 'Available types: relay'],
            'unknown site' => [['site' => 'nope'], "Unknown site 'nope'."],
            'unknown type' => [['--type' => 'atom'], "Unknown type 'atom'."],
            'invalid url' => [['--url' => 'not a url'], 'is not a valid http(s) URL.'],
        ];
    }
}
