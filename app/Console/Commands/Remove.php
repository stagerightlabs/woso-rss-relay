<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ResolvesSite;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Relay\Article;

final class Remove extends Command
{
    use ResolvesSite;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:remove
        {site : The slug of the site whose articles should be removed}
        {--key=* : Remove the articles with these keys}
        {--empty-title : Remove articles with a missing or blank title}
        {--date-fallback : Remove articles published within a minute of being stored}
        {--all : Remove every article for the site}
        {--dry-run : List the matching articles without removing them}
        {--force : Remove without asking for confirmation}
        {--gather : Gather the site again after removing articles}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove stored articles for one site, such as ones saved by a broken parser';

    /**
     * How close publication and storage times must be to suggest the date fell back to "now".
     */
    private const FALLBACK_WINDOW_SECONDS = 60;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        /** @var string $slug */
        $slug = $this->argument('site');
        $site = $this->resolveSite($slug);
        if (!$site) {
            return self::FAILURE;
        }

        /** @var list<string> $keys */
        $keys = $this->option('key');
        $emptyTitle = (bool) $this->option('empty-title');
        $dateFallback = (bool) $this->option('date-fallback');
        $all = (bool) $this->option('all');

        if ($keys === [] && !$emptyTitle && !$dateFallback && !$all) {
            $this->components->error('Choose which articles to remove with --key, --empty-title, --date-fallback or --all.');

            return self::FAILURE;
        }

        // An article matches when any of the chosen filters match it.
        $articles = Article::where('site', $site::slug())
            ->latest('published_at')
            ->get()
            ->filter(fn(Article $article) => $all
                || in_array($article->key, $keys, true)
                || ($emptyTitle && blank($article->title))
                || ($dateFallback && $this->dateFellBack($article)));

        if ($articles->isEmpty()) {
            $this->components->info("No matching articles for {$site->title()}");

            return self::SUCCESS;
        }

        $this->list($articles);

        $count = $articles->count();
        $noun = Str::plural('article', $count);

        if ($this->option('dry-run')) {
            $this->components->info("Dry run: {$count} {$noun} would be removed");

            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm("Remove {$count} {$noun} from {$site->title()}?")) {
            $this->components->info('Nothing was removed');

            return self::SUCCESS;
        }

        Article::whereIn('id', $articles->modelKeys())->delete();

        $this->components->info("Removed {$count} {$noun} from {$site->title()}");
        $this->line("  Articles only come back if they are still on the site's index page.");

        $result = self::SUCCESS;
        if ($this->option('gather')) {
            $result = $this->call('gather', ['site' => $site::slug()]);
        } else {
            $this->line("  Run <options=bold>gather {$site::slug()}</> to fetch them again.");
        }

        $this->line('  Run <options=bold>cloudflare:purge</> so Cloudflare stops serving the old feed.');

        return $result;
    }

    /**
     * Whether an article's publication date looks like it fell back to the time it was stored.
     */
    private function dateFellBack(Article $article): bool
    {
        if (is_null($article->published_at) || is_null($article->created_at)) {
            return false;
        }

        return abs($article->published_at->diffInSeconds($article->created_at)) <= self::FALLBACK_WINDOW_SECONDS;
    }

    /**
     * Print the matching articles.
     *
     * @param Collection<int,Article> $articles
     */
    private function list(Collection $articles): void
    {
        $this->table(
            ['Key', 'Title', 'Published', 'Stored'],
            $articles->map(fn(Article $article) => [
                $article->key,
                Str::limit($article->title ?? '', 60),
                $article->published_at?->toDateTimeString() ?? '',
                $article->created_at?->toDateTimeString() ?? '',
            ]),
        );
    }
}
