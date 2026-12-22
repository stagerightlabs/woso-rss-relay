<?php

declare(strict_types=1);

namespace Relay\Parsing;

use Relay\Sites\Nwsl as NwslSite;

final class Nwsl extends Dapi
{
    /**
     * The slug of the site the articles belong to.
     */
    protected function site(): string
    {
        return NwslSite::slug();
    }

    /**
     * The host of the public website.
     */
    protected function host(): string
    {
        return 'www.nwslsoccer.com';
    }
}
