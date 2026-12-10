<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Relay\Sites\Catalog;
use Relay\Sites\Site;

final class Sites extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:sites';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List every site in the catalog and where its content comes from';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $rows = Catalog::all()->map(fn(Site $site) => [
            $site::slug(),
            $this->source($site),
            ($parser = $site->parser()) ? class_basename($parser) : '',
            $site->rss() ?? '',
            $site->youtube() ?? '',
        ]);

        $this->table(['Slug', 'Source', 'Parser', 'RSS', 'YouTube'], $rows);

        return self::SUCCESS;
    }

    /**
     * Describe where a site's articles come from.
     */
    private function source(Site $site): string
    {
        return match (true) {
            !is_null($site->parser()) => 'parser',
            !is_null($site->rss()) => 'rss',
            default => '<fg=yellow>none</>',
        };
    }
}
