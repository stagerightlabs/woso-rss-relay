<?php

declare(strict_types=1);

use App\Console\Commands\Gather;
use App\Console\Commands\Prune;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Relay\Sites\Catalog;

// Feeds change when the gather finishes, so purge them from Cloudflare's cache
// rather than letting readers wait out the edge TTL.
Schedule::command(Gather::class)
    ->timezone('America/Los_Angeles')
    ->at('04:00')
    ->after(fn() => Artisan::call('cloudflare:purge', [
        'paths' => [
            '/feed/updates',
            ...Catalog::slugs()->map(fn(string $slug) => "/feed/{$slug}")->all(),
        ],
    ]));

Schedule::command(Prune::class)
    ->timezone('America/Los_Angeles')
    ->at('05:00');
