<?php

declare(strict_types=1);

namespace Relay\Sites;

use Relay\Parsing\Parser;

class ColumbusFlight implements Site
{
    public static function slug(): string
    {
        return 'columbus-flight';
    }

    public function logo(): string
    {
        return asset('images/columbus-flight-crest.svg');
    }

    public function title(): string
    {
        return 'Columbus Flight';
    }

    public function description(): ?string
    {
        return null;
    }

    public function url(): string
    {
        return 'https://columbusflight.com';
    }

    public function category(): Category
    {
        return Category::NWSL;
    }

    public function parser(): ?Parser
    {
        return null;
    }

    /**
     * The RSS feed URL provided by the site.
     *
     * The club's WordPress feed, https://columbusflight.com/feed/, answers
     * non-browser clients with a 403 bot challenge, so it is not listed.
     */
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
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=UC3wq55SYfyvkSh8quXTTfSQ';
    }

    /**
     * Whether to leave the site off the home page.
     */
    public function hidden(): bool
    {
        return false;
    }
}
