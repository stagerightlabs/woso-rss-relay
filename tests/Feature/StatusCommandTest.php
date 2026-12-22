<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Sites\Catalog;
use Relay\Sites\Site;
use Tests\TestCase;

class StatusCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10 12:00:00');
    }

    private function row(string $site, int $articles, string $newest, string $stored, string $result): string
    {
        return '/\|\s+' . implode('\s+\|\s+', [$site, $articles, $newest, $stored, $result]) . '\s+\|/';
    }

    #[Test]
    public function it_summarises_a_sites_articles(): void
    {
        Article::factory()->create(['published_at' => now()->subDays(9), 'created_at' => now()->subDays(8)]);
        Article::factory()->create(['published_at' => now()->subDays(2), 'created_at' => now()->subDay()]);

        Artisan::call('relay:status');

        $this->assertMatchesRegularExpression(
            $this->row('portland-thorns', 2, '2026-12-08', '2026-12-09', 'ok'),
            Artisan::output(),
        );
    }

    #[Test]
    public function it_marks_old_articles_stale(): void
    {
        Article::factory()->create(['published_at' => now()->subDays(40)]);

        Artisan::call('relay:status');
        $this->assertMatchesRegularExpression(
            $this->row('portland-thorns', 1, '2026-10-31', '2026-12-10', 'stale'),
            Artisan::output(),
        );

        Artisan::call('relay:status', ['--stale' => 60]);
        $this->assertMatchesRegularExpression(
            $this->row('portland-thorns', 1, '2026-10-31', '2026-12-10', 'ok'),
            Artisan::output(),
        );
    }

    #[Test]
    public function it_fails_when_a_site_has_no_articles(): void
    {
        $this->assertSame(1, Artisan::call('relay:status'));

        $this->assertMatchesRegularExpression($this->row('portland-thorns', 0, '-', '-', 'empty'), Artisan::output());
    }

    #[Test]
    public function stale_sites_alone_do_not_fail(): void
    {
        foreach ($this->sitesWithParsers() as $slug) {
            Article::factory()->create(['site' => $slug, 'published_at' => now()->subDays(40)]);
        }

        $this->assertSame(0, Artisan::call('relay:status'));
    }

    #[Test]
    public function it_leaves_out_sites_without_a_parser(): void
    {
        Artisan::call('relay:status');
        $output = Artisan::output();

        $this->assertStringContainsString('portland-thorns', $output);
        $this->assertStringNotContainsString('bayfc', $output);
    }

    /**
     * @return list<string>
     */
    private function sitesWithParsers(): array
    {
        return array_values(Catalog::all()
            ->filter(fn(Site $site) => !is_null($site->parser()))
            ->map(fn(Site $site) => $site::slug())
            ->all());
    }
}
