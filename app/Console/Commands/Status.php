<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Relay\Article;
use Relay\Sites\Catalog;
use Relay\Sites\Site;

final class Status extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:status
        {--stale=30 : Mark sites whose newest article is older than this many days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show the stored articles for each site with a parser, to spot one that has stopped producing them';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $staleDays = (int) $this->option('stale');
        $cutoff = now()->subDays($staleDays);

        $totals = Article::query()
            ->toBase()
            ->select('site')
            ->selectRaw('count(*) as articles, max(published_at) as newest, max(created_at) as stored')
            ->groupBy('site')
            ->get()
            ->keyBy('site');

        $rows = [];
        $empty = 0;
        $stale = 0;

        foreach (Catalog::all()->filter(fn(Site $site) => !is_null($site->parser())) as $site) {
            /** @var object{articles: int, newest: string|null, stored: string|null}|null $total */
            $total = $totals->get($site::slug());
            $newest = $this->date($total?->newest);

            if (!$total) {
                $empty++;
                $verdict = '<fg=red>empty</>';
            } elseif (!$newest || $newest->lt($cutoff)) {
                $stale++;
                $verdict = '<fg=yellow>stale</>';
            } else {
                $verdict = '<fg=green>ok</>';
            }

            $rows[] = [
                $site::slug(),
                $total->articles ?? 0,
                $newest?->toDateString() ?? '-',
                $this->date($total?->stored)?->toDateString() ?? '-',
                $verdict,
            ];
        }

        $this->table(['Site', 'Articles', 'Newest', 'Last stored', 'Result'], $rows);

        if ($stale > 0) {
            $this->components->warn("{$stale} stale (newest article older than {$staleDays} days)");
        }

        if ($empty > 0) {
            $this->components->error("{$empty} with no articles");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * A stored date, or null when there is none.
     */
    private function date(?string $value): ?CarbonImmutable
    {
        return $value ? new CarbonImmutable($value) : null;
    }
}
