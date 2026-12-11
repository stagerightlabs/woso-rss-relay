<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class PurgeCloudflareCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cloudflare:purge {paths?* : Paths to purge (such as /feed/updates) instead of the whole hostname}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Purge Cloudflare's cache for this app's hostname, or for specific paths";

    /**
     * The most URLs Cloudflare accepts in one purge request.
     */
    private const MAX_FILES = 30;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $zone = config('services.cloudflare.zone_id');
        $token = config('services.cloudflare.purge_token');

        if (!is_string($zone) || $zone === '' || !is_string($token) || $token === '') {
            $this->warn('Cloudflare zone ID or purge token is not configured; skipping cache purge.');

            return Command::SUCCESS;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            $this->error('Could not determine the hostname from APP_URL.');

            return Command::FAILURE;
        }

        $paths = array_values(array_filter((array) $this->argument('paths'), is_string(...)));
        $base = rtrim((string) config('app.url'), '/');

        $payloads = $paths === []
            ? [['hosts' => [$host]]]
            : array_map(
                fn(array $chunk) => ['files' => $chunk],
                array_chunk(array_map(fn(string $path) => $base . '/' . ltrim($path, '/'), $paths), self::MAX_FILES),
            );

        foreach ($payloads as $payload) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(10)
                    ->retry(2, 1000, throw: false)
                    ->post("https://api.cloudflare.com/client/v4/zones/{$zone}/purge_cache", $payload);
            } catch (ConnectionException $e) {
                $this->error("Could not reach the Cloudflare API: {$e->getMessage()}");

                return Command::FAILURE;
            }

            if ($response->failed() || $response->json('success') !== true) {
                $this->error("Cloudflare cache purge failed with status {$response->status()}: {$response->body()}");

                return Command::FAILURE;
            }
        }

        $this->info($paths === []
            ? "Purged Cloudflare cache for {$host}."
            : 'Purged ' . count($paths) . " paths from the Cloudflare cache for {$host}.");

        return Command::SUCCESS;
    }
}
