<?php

declare(strict_types=1);

namespace Relay\Sites;

use Relay\Parsing\Courage as CourageParser;

final class NorthCarolinaCourage implements Site
{
    /**
     * The slug used to identify the site.
     */
    public static function slug(): string
    {
        return 'nc-courage';
    }

    /**
     * The site logo asset URL.
     */
    public function logo(): string
    {
        return asset('images/nc-courage-logo.png');
    }

    /**
     * The title of the site.
     */
    public function title(): string
    {
        return 'North Carolina Courage';
    }

    /**
     * A description of the site.
     */
    public function description(): ?string
    {
        return null;
    }

    /**
     * The site URL.
     */
    public function url(): string
    {
        return 'https://www.nccourage.com/';
    }

    /**
     * The site's category.
     */
    public function category(): Category
    {
        return Category::NWSL;
    }

    /**
     * The parser responsible for reading this site, if applicable.
     *
     * @phpstan-ignore return.unusedType
     */
    public function parser(): ?\Relay\Parsing\Parser
    {
        return new CourageParser();
    }

    /**
     * The RSS feed URL provided by the site.
     *
     * The club's Next.js site no longer publishes an RSS feed.
     */
    public function rss(): ?string
    {
        return null;
    }

    /**
     * The relay RSS feed URL.
     *
     * @phpstan-ignore return.unusedType
     */
    public function relay(): ?string
    {
        return route('feed', $this->slug());
    }

    /**
     * The YouTube RSS feed URL.
     *
     * @phpstan-ignore return.unusedType
     */
    public function youtube(): ?string
    {
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=UC6A1Ay5UQhpBM5iyB6Y-oBg';
    }

    /**
     * Whether to leave the site off the home page.
     */
    public function hidden(): bool
    {
        return false;
    }
}
