<?php

declare(strict_types=1);

namespace Relay\Sites;

use Relay\Parsing\Atlanta;
use Relay\Parsing\Parser;

class AtlantaCity implements Site
{
    public static function slug(): string
    {
        return 'atlanta-city';
    }

    public function logo(): string
    {
        return asset('images/atlanta-city-fc-crest.avif');
    }

    public function title(): string
    {
        return 'Atlanta City FC';
    }

    public function description(): ?string
    {
        return null;
    }

    public function url(): string
    {
        return 'https://www.atlcty.com/';
    }

    public function category(): Category
    {
        return Category::NWSL;
    }

    public function parser(): ?Parser
    {
        return new Atlanta();
    }

    public function rss(): ?string
    {
        return null;
    }

    public function relay(): ?string
    {
        return route('feed', $this->slug());
    }

    public function youtube(): ?string
    {
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=UCXnlZdtajKjyhq7mA6d_wgQ';
    }

    /**
     * Whether to leave the site off the home page.
     */
    public function hidden(): bool
    {
        return false;
    }
}
