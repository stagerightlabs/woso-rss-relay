<?php

declare(strict_types=1);

namespace App\Console\Concerns;

/**
 * Reads the --url option, falling back to APP_URL.
 *
 * @mixin \Illuminate\Console\Command
 */
trait ResolvesBaseUrl
{
    /**
     * The URL given by --url, or APP_URL.
     */
    protected function requestedUrl(): string
    {
        $url = $this->option('url');

        return is_string($url) && $url !== '' ? $url : (string) config('app.url');
    }

    /**
     * The URL without a trailing slash, or null when it is not a valid http(s) URL.
     */
    protected function baseUrl(string $url): ?string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        if (!in_array($scheme, ['http', 'https'], true) || !is_string($host) || $host === '') {
            return null;
        }

        return rtrim($url, '/');
    }
}
