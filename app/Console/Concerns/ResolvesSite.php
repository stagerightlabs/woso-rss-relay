<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use Relay\Sites\Catalog;
use Relay\Sites\Site;

/**
 * @mixin \Illuminate\Console\Command
 */
trait ResolvesSite
{
    /**
     * Look up a site by slug, printing the valid slugs when it is unknown.
     */
    protected function resolveSite(string $slug): ?Site
    {
        $site = Catalog::find($slug);

        if (!$site) {
            $this->components->error("Unknown site '{$slug}'.");
            $this->line('Valid sites: ' . Catalog::slugs()->implode(', '));
        }

        return $site;
    }
}
