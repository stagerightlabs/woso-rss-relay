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
    protected $signature = 'cloudflare:purge';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Purge Cloudflare's cache for this app's hostname";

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

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->retry(2, 1000, throw: false)
                ->post("https://api.cloudflare.com/client/v4/zones/{$zone}/purge_cache", [
                    'hosts' => [$host],
                ]);
        } catch (ConnectionException $e) {
            $this->error("Could not reach the Cloudflare API: {$e->getMessage()}");

            return Command::FAILURE;
        }

        if ($response->failed() || $response->json('success') !== true) {
            $this->error("Cloudflare cache purge failed with status {$response->status()}: {$response->body()}");

            return Command::FAILURE;
        }

        $this->info("Purged Cloudflare cache for {$host}.");

        return Command::SUCCESS;
    }
}
