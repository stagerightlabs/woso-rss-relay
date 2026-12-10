<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\ResolvesSite;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Collection;
use Relay\Sites\Catalog;
use Relay\Sites\Site;
use SimpleXMLElement;

final class Feeds extends Command
{
    use ResolvesSite;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'relay:feeds
        {site? : Check only this site}
        {--stale=30 : Mark feeds whose newest item is older than this many days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check that the RSS and YouTube feeds for each site are up and recent';

    public function __construct(private Factory $http)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        /** @var string|null $slug */
        $slug = $this->argument('site');

        if (is_null($slug)) {
            $sites = Catalog::all();
        } else {
            $site = $this->resolveSite($slug);
            if (!$site) {
                return self::FAILURE;
            }
            $sites = new Collection([$site]);
        }

        $staleDays = (int) $this->option('stale');
        $rows = [];
        $failures = 0;
        $stale = 0;

        foreach ($sites as $site) {
            foreach ($this->feeds($site) as $type => $url) {
                $result = $this->check($url);

                if ($result['error']) {
                    $failures++;
                    $verdict = "<fg=red>{$result['error']}</>";
                } elseif ($result['newest'] && $result['newest']->lt(now()->subDays($staleDays))) {
                    $stale++;
                    $verdict = '<fg=yellow>stale</>';
                } else {
                    $verdict = '<fg=green>ok</>';
                }

                $rows[] = [
                    $site::slug(),
                    $type,
                    $result['status'] ?? '-',
                    $result['items'] ?? '-',
                    $result['newest']?->toDateString() ?? '-',
                    $verdict,
                ];
            }
        }

        if ($rows === []) {
            $this->components->info('No feeds to check');

            return self::SUCCESS;
        }

        $this->table(['Site', 'Feed', 'Status', 'Items', 'Newest', 'Result'], $rows);

        if ($stale > 0) {
            $this->components->warn("{$stale} stale (newest item older than {$staleDays} days)");
        }

        if ($failures > 0) {
            $this->components->error("{$failures} failed");

            return self::FAILURE;
        }

        $this->components->success(count($rows) . ' feeds are up');

        return self::SUCCESS;
    }

    /**
     * The external feeds a site publishes, keyed by type.
     *
     * @return array<string,string>
     */
    private function feeds(Site $site): array
    {
        return array_filter([
            'rss' => $site->rss(),
            'youtube' => $site->youtube(),
        ]);
    }

    /**
     * Fetch and parse one feed.
     *
     * @return array{status: int|null, items: int|null, newest: CarbonImmutable|null, error: string|null}
     */
    private function check(string $url): array
    {
        $result = ['status' => null, 'items' => null, 'newest' => null, 'error' => null];

        try {
            /** @var \Illuminate\Http\Client\Response $response */
            $response = $this->http->timeout(15)->get($url);
        } catch (ConnectionException) {
            return [...$result, 'error' => 'unreachable'];
        }

        $result['status'] = $response->status();
        if (!$response->successful()) {
            return [...$result, 'error' => 'http error'];
        }

        $xml = $this->parse($response->body());
        if (!$xml) {
            return [...$result, 'error' => 'invalid xml'];
        }

        if (!in_array($xml->getName(), ['rss', 'feed', 'RDF'], true)) {
            return [...$result, 'error' => 'not a feed'];
        }

        $dates = $this->itemDates($xml);
        $result['items'] = $dates->count();
        $result['newest'] = $dates->filter()->max();

        if ($dates->isEmpty()) {
            $result['error'] = 'no items';
        }

        return $result;
    }

    /**
     * Parse a feed body without emitting libxml warnings.
     */
    private function parse(string $body): ?SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml === false ? null : $xml;
    }

    /**
     * The publication date of each item in an RSS or Atom feed, null where it is missing or unreadable.
     *
     * @return Collection<int,CarbonImmutable|null>
     */
    private function itemDates(SimpleXMLElement $xml): Collection
    {
        $dates = new Collection();

        // RSS 2.0
        foreach ($xml->channel->item ?? [] as $item) {
            $dates->push($this->date((string) $item->pubDate));
        }

        // Atom, which declares its namespace as the default
        foreach ($xml->children('http://www.w3.org/2005/Atom')->entry ?? [] as $entry) {
            $dates->push($this->date((string) ($entry->published ?: $entry->updated)));
        }

        return $dates;
    }

    /**
     * Parse a feed date, returning null when it is empty or invalid.
     */
    private function date(string $value): ?CarbonImmutable
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return new CarbonImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
