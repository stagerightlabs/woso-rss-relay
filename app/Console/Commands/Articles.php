<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ResolvesSite;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Relay\Article;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;

final class Articles extends Command
{
    use ResolvesSite;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:articles
        {site : The slug of the site whose articles should be listed}
        {--limit=20 : The most articles to list}
        {--columns=key,title,published : The columns to show, in order, from key, title, published and link}
        {--plain : Print tab-separated values with no table or header, for use in pipes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "List a site's stored articles, newest first";

    /**
     * The headings of the columns that can be shown.
     */
    private const COLUMNS = ['key' => 'Key', 'title' => 'Title', 'published' => 'Published', 'link' => 'Link'];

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

        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($limit === false) {
            $this->components->error('--limit must be a whole number of 1 or more.');

            return self::FAILURE;
        }

        /** @var string $option */
        $option = $this->option('columns');
        $columns = array_map(trim(...), explode(',', $option));
        if (array_diff($columns, array_keys(self::COLUMNS)) !== []) {
            $this->components->error('--columns must be a comma-separated list from: ' . implode(', ', array_keys(self::COLUMNS)));

            return self::FAILURE;
        }

        $articles = Article::where('site', $site::slug())
            ->latest('published_at')
            ->limit($limit)
            ->get();

        if ($articles->isEmpty()) {
            $message = "No stored articles for {$site->title()}";
            // Keep stdout empty when it is being piped
            if ($this->option('plain')) {
                $this->output->getErrorStyle()->writeln($message);
            } else {
                $this->components->info($message);
            }

            return self::SUCCESS;
        }

        $plain = (bool) $this->option('plain');
        $rows = $articles->map(fn(Article $article) => array_map(
            fn(string $column) => $this->value($article, $column, $plain),
            $columns,
        ));

        if ($plain) {
            foreach ($rows as $row) {
                $this->output->writeln(implode("\t", $row), OutputInterface::OUTPUT_RAW);
            }

            return self::SUCCESS;
        }

        $this->table(array_map(fn(string $column) => self::COLUMNS[$column], $columns), $rows);

        return self::SUCCESS;
    }

    /**
     * One cell of the output. Titles are only shortened and escaped for the table.
     */
    private function value(Article $article, string $column, bool $plain): string
    {
        return match ($column) {
            'key' => $article->key,
            // Tabs and newlines would break the plain format
            'title' => $plain
                ? Str::squish($article->title ?? '')
                : OutputFormatter::escape(Str::limit($article->title ?? '', 60)),
            'published' => $article->published_at?->toDateTimeString() ?? '',
            default => $article->link ?? '',
        };
    }
}
