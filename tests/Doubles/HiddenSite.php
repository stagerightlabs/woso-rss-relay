<?php

declare(strict_types=1);

namespace Tests\Doubles;

use Relay\Parsing\Parser;
use Relay\Sites\Category;
use Relay\Sites\Site;

/**
 * A club that is not listed on the home page.
 */
final class HiddenSite implements Site
{
    public static function slug(): string
    {
        return 'hidden-club';
    }

    public function logo(): string
    {
        return '';
    }

    public function title(): string
    {
        return 'Hidden Club';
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
        return route('feed', self::slug());
    }

    public function youtube(): ?string
    {
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=hidden';
    }

    /**
     * Whether to leave the site off the home page.
     */
    public function hidden(): bool
    {
        return true;
    }
}
