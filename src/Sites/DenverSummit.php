<?php

declare(strict_types=1);

namespace Relay\Sites;

use Relay\Parsing\Parser;
use Relay\Parsing\Summit;

class DenverSummit implements Site
{
    public static function slug(): string
    {
        return 'denver-summit';
    }

    public function logo(): string
    {
        return asset('images/denver-summit-crest.png');
    }

    public function title(): string
    {
        return 'Denver Summit';
    }

    public function description(): ?string
    {
        return null;
    }

    public function url(): string
    {
        return 'https://www.denversummitfc.com';
    }

    public function category(): Category
    {
        return Category::NWSL;
    }

    public function parser(): ?Parser
    {
        return new Summit();
    }

    /**
     * The RSS feed URL provided by the site.
     *
     * The club's WordPress feed refuses non-browser clients with a 403.
     */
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
        return 'https://www.youtube.com/feeds/videos.xml?channel_id=UC55HcqZQqqdnkjsWWrD01Wg';
    }

    /**
     * Whether to leave the site off the home page.
     */
    public function hidden(): bool
    {
        return false;
    }
}
