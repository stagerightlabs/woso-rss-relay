<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Tests\TestCase;

class ArticlesCommandTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_lists_a_sites_articles_newest_first(): void
    {
        Article::factory()->create(['key' => 'older', 'published_at' => now()->subDays(5)]);
        Article::factory()->create([
            'key' => 'newer',
            'title' => 'A <b>bold</b> headline',
            'link' => 'https://www.thorns.com/news/newer',
            'published_at' => now()->subDay(),
        ]);

        $this->assertSame(0, Artisan::call('relay:articles', ['site' => 'portland-thorns']));
        $output = Artisan::output();

        $this->assertStringContainsString('A <b>bold</b> headline', $output);
        $this->assertStringNotContainsString('https://www.thorns.com/news/newer', $output);
        $this->assertLessThan(strpos($output, 'older'), strpos($output, 'newer'));
    }

    #[Test]
    public function it_shows_the_chosen_columns_in_order(): void
    {
        Article::factory()->create(['key' => 'only', 'link' => 'https://www.thorns.com/news/only']);

        Artisan::call('relay:articles', ['site' => 'portland-thorns', '--columns' => 'link,key']);

        $this->assertMatchesRegularExpression('/\|\s+Link\s+\|\s+Key\s+\|/', Artisan::output());
    }

    #[Test]
    public function it_prints_plain_tab_separated_values(): void
    {
        $title = 'A <b>long</b> headline that runs well past the sixty characters a table allows';
        Article::factory()->create(['key' => 'only', 'title' => $title]);

        Artisan::call('relay:articles', ['site' => 'portland-thorns', '--columns' => 'key,title', '--plain' => true]);

        $this->assertSame("only\t{$title}\n", Artisan::output());
    }

    #[Test]
    public function it_rejects_an_unknown_column(): void
    {
        $this->artisan('relay:articles', ['site' => 'portland-thorns', '--columns' => 'key,author'])
            ->expectsOutputToContain('--columns must be')
            ->assertFailed();
    }

    #[Test]
    public function it_limits_the_number_of_articles(): void
    {
        Article::factory()->create(['key' => 'older', 'published_at' => now()->subDays(5)]);
        Article::factory()->create(['key' => 'newer', 'published_at' => now()->subDay()]);

        Artisan::call('relay:articles', ['site' => 'portland-thorns', '--limit' => 1]);
        $output = Artisan::output();

        $this->assertStringContainsString('newer', $output);
        $this->assertStringNotContainsString('older', $output);
    }

    #[Test]
    public function it_leaves_out_other_sites(): void
    {
        Article::factory()->create(['key' => 'ours']);
        Article::factory()->create(['key' => 'theirs', 'site' => 'gotham']);

        Artisan::call('relay:articles', ['site' => 'portland-thorns']);
        $output = Artisan::output();

        $this->assertStringContainsString('ours', $output);
        $this->assertStringNotContainsString('theirs', $output);
    }

    #[Test]
    public function it_says_when_there_are_no_articles(): void
    {
        $this->artisan('relay:articles', ['site' => 'portland-thorns'])
            ->expectsOutputToContain('No stored articles')
            ->assertSuccessful();
    }

    #[Test]
    public function it_fails_for_an_unknown_site(): void
    {
        $this->artisan('relay:articles', ['site' => 'nope'])
            ->expectsOutputToContain("Unknown site 'nope'.")
            ->assertFailed();
    }

    #[Test]
    #[DataProvider('invalidLimits')]
    public function it_rejects_an_invalid_limit(string $limit): void
    {
        $this->artisan('relay:articles', ['site' => 'portland-thorns', '--limit' => $limit])
            ->expectsOutputToContain('--limit must be a whole number')
            ->assertFailed();
    }

    /**
     * @return array<string,array{string}>
     */
    public static function invalidLimits(): array
    {
        return ['zero' => ['0'], 'negative' => ['-1'], 'not a number' => ['ten']];
    }
}
