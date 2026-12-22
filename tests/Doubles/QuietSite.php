<?php

declare(strict_types=1);

namespace Tests\Doubles;

use Relay\Parsing\Parser;
use Relay\Sites\Category;
use Relay\Sites\Site;

/**
 * A club with a YouTube channel but no parser and no news feed.
 */
final class QuietSite implements Site
{
    public static function slug(): string
    {
        return 'quiet-club';
    }

    public function logo(): string
    {
        return '';
    }

    public function title(): string
    {
        return 'Quiet Club';
    }

    public function description(): ?string
    {
        return null;
    }

    public function url(): string
    {
        return 'https://example.com/';
    }

    public function category(): Category
    {
        return Category::NWSL;
    }

    public function parser(): ?Parser
    {
        return null;
    }

    public function rss(): ?string
    {
        return null;
    }

    public function relay(): ?string
    {
        return null;
    }

    public function youtube(): ?string
    {
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=quiet';
    }

    /**
     * Whether to leave the site off the home page.
     */
    public function hidden(): bool
    {
        return false;
    }
}
