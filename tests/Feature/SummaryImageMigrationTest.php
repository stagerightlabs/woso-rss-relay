<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Tests\TestCase;

class SummaryImageMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const IMAGE = '<p><img src="https://example.com/a.png?w=1200&q=75" alt="A title" /></p>';

    private const CONTENT = self::IMAGE . "\n\n<p>Body text.</p>\n";

    #[Test]
    #[DataProvider('sites')]
    public function it_leads_a_plain_summary_with_the_content_image(string $site)
    {
        $article = Article::factory()->create([
            'site' => $site,
            'summary' => "Goals & <assists>\n\u{200B}\nA second line.",
            'content' => self::CONTENT,
        ]);

        $this->migrate();
        $this->migrate();

        $this->assertSame(
            self::IMAGE . "\n\n<p>Goals &amp; &lt;assists&gt;</p>\n<p>A second line.</p>\n",
            $article->refresh()->summary,
        );
        $this->assertSame(self::CONTENT, $article->content);
    }

    /**
     * @return array<string,array{string}>
     */
    public static function sites(): array
    {
        return ['nwsl' => ['nwsl'], 'nc-courage' => ['nc-courage'], 'gotham' => ['gotham']];
    }

    #[Test]
    public function it_leaves_other_rows_alone()
    {
        $noImage = Article::factory()->create(['site' => 'nwsl', 'summary' => 'Text.', 'content' => "<p>Body.</p>\n"]);
        $done = Article::factory()->create(['site' => 'gotham', 'summary' => self::CONTENT, 'content' => self::CONTENT]);
        $other = Article::factory()->create(['site' => 'us-soccer', 'summary' => 'Text.', 'content' => self::CONTENT]);

        $this->migrate();

        $this->assertSame('Text.', $noImage->refresh()->summary);
        $this->assertSame(self::CONTENT, $done->refresh()->summary);
        $this->assertSame('Text.', $other->refresh()->summary);
    }

    private function migrate(): void
    {
        (require database_path('migrations/2026_12_23_000000_add_images_to_plain_text_summaries.php'))->up();
    }
}
