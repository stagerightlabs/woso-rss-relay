<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ResolvesSite;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Factory;
use Illuminate\Log\LogManager;
use Illuminate\Support\Collection;
use Relay\Article;
use Relay\Sites\Catalog;
use Relay\Sites\Site;

final class Gather extends Command
{
    use ResolvesSite;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gather {site?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gather content from registered sources';

    public function __construct(private Factory $http, private LogManager $log)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $sources = $this->sources();
        if (is_null($sources)) {
            return self::FAILURE;
        }

        foreach ($sources as $site) {
            $this->gather($site);
        }

        return self::SUCCESS;
    }

    /**
     * Check a news source for new articles.
     */
    public function gather(Site $site): void
    {
        $parser = $site->parser();
        if (!$parser) {
            return;
        }

        $this->log->info("Gathering articles for {$site->title()}");

        // Look at the source index for a list of articles
        /** @var \Illuminate\Http\Client\Response $response */
        $response = $this->http->get($parser->target());
        if (!$response->successful()) {
            $this->log->error("Received {$response->status()} error when checking '{$parser->target()}'");
            return;
        }

        // Loop through the articles found and fetch content for new entries
        foreach ($parser->entries($response) as $entry) {
            // Does the article exist?
            if (Article::where('key', $entry->key)->where('site', $site->slug())->exists()) {
                continue;
            }

            // If not, attempt to create a new entry.
            /** @var \Illuminate\Http\Client\Response $response */
            $response = $this->http->get($entry->url);
            if (!$response->successful()) {
                $this->log->error("Received {$response->status()} error when checking '{$entry->url}'");
                continue;
            }

            $article = $parser->article($response, $entry->context);
            $article->save();

            $this->log->info("New Article for {$site->title()}: {$article->title}");
        }
    }

    /**
     * The list of sources to check, or null when the requested site is unknown.
     *
     * @return Collection<array-key,Site>|null
     */
    public function sources(): ?Collection
    {
        /** @var string|null $slug */
        $slug = $this->argument('site');

        if (is_null($slug)) {
            return Catalog::all()->filter(fn(Site $site) => !is_null($site->parser()));
        }

        $site = $this->resolveSite($slug);
        if (!$site) {
            return null;
        }

        if (is_null($site->parser())) {
            $this->components->warn("{$site->title()} has no parser; nothing to gather.");

            return new Collection();
        }

        return new Collection([$site]);
    }
}
