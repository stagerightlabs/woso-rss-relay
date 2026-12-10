<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ResolvesSite;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use Relay\Parsing\Entry;

final class Fixture extends Command
{
    use ResolvesSite;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:fixture
        {site : The slug of the site to capture}
        {--entry=0 : The index entry to save as the article fixture}
        {--path= : The directory to write to (defaults to tests/stubs)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Download a site's live index and one article into the parser's test fixtures";

    public function __construct(private Factory $http, private Filesystem $files)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->components->error('relay:fixture writes test fixtures and cannot run in production.');

            return self::FAILURE;
        }

        /** @var string $slug */
        $slug = $this->argument('site');
        $site = $this->resolveSite($slug);
        if (!$site) {
            return self::FAILURE;
        }

        $parser = $site->parser();
        if (!$parser) {
            $this->components->error("{$site->title()} has no parser, so it has no fixtures.");

            return self::FAILURE;
        }

        $name = Str::kebab(class_basename($parser));

        // Index
        $response = $this->fetch($parser->target());
        if (!$response) {
            return self::FAILURE;
        }

        $written = [$this->write($name, $response)];

        $entries = $parser->entries($response)->values();
        if ($entries->isEmpty()) {
            $this->report($written);
            $this->components->error('The index produced no entries, so no article was saved.');

            return self::FAILURE;
        }

        // Article
        $index = $this->option('entry');
        $entry = is_numeric($index) ? $entries->get((int) $index) : null;
        if (!$entry instanceof Entry) {
            $this->report($written);
            $this->components->error("There is no entry at index '{$index}'; choose 0 to " . ($entries->count() - 1) . '.');

            return self::FAILURE;
        }

        $response = $this->fetch($entry->url);
        if (!$response) {
            $this->report($written);

            return self::FAILURE;
        }

        $written[] = $this->write("{$name}-article", $response);

        $this->report($written);
        $this->components->info('Update the expected values in tests/Relay/Parsing/' . class_basename($parser) . 'Test.php to match');

        return self::SUCCESS;
    }

    /**
     * GET a URL, returning null and printing an error when it fails.
     */
    private function fetch(string $url): ?Response
    {
        /** @var Response $response */
        $response = $this->http->get($url);

        if (!$response->successful()) {
            $this->components->error("Received a {$response->status()} response from {$url}");

            return null;
        }

        return $response;
    }

    /**
     * Save a response body, naming the file by its content type, and return the path.
     */
    private function write(string $name, Response $response): string
    {
        $extension = Str::contains($response->header('Content-Type'), 'json') ? 'json' : 'html';
        $path = $this->directory() . "/{$name}.{$extension}";

        $this->files->ensureDirectoryExists($this->directory());
        $this->files->put($path, $response->body());

        return $path;
    }

    /**
     * The directory fixtures are written to.
     */
    private function directory(): string
    {
        $path = $this->option('path');

        return is_string($path) && $path !== ''
            ? rtrim($path, '/')
            : base_path('tests/stubs');
    }

    /**
     * List the files that were written.
     *
     * @param list<string> $paths
     */
    private function report(array $paths): void
    {
        foreach ($paths as $path) {
            $this->components->twoColumnDetail('Wrote', Str::after($path, base_path() . '/'));
        }
    }
}
