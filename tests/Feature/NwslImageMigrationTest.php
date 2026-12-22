<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Tests\TestCase;

class NwslImageMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const PROXY = 'https://www.nwslsoccer.com/_next/image?url=https%3A%2F%2Fimages.nwslsoccer.com%2Fimage%2Fprivate%2Ft_ratio21_9-size60%2Fprd%2Fabc123&w=1920&q=75';

    #[Test]
    public function it_rewrites_only_nwsl_image_proxy_urls()
    {
        $html = '<p><img src="' . self::PROXY . "\" alt=\"A title\" /></p>\n\n<p>Body text.</p>\n";
        $proxied = Article::factory()->create(['site' => 'nwsl', 'content' => $html]);
        $plain = Article::factory()->create(['site' => 'nwsl', 'content' => "<p>Body text.</p>\n"]);
        $other = Article::factory()->create(['site' => 'us-soccer', 'content' => $html]);

        (require database_path('migrations/2026_12_22_000000_link_nwsl_images_directly.php'))->up();

        $this->assertSame(
            "<p><img src=\"https://images.nwslsoccer.com/image/private/t_ratio21_9-size60/prd/abc123\" alt=\"A title\" /></p>\n\n<p>Body text.</p>\n",
            $proxied->refresh()->content,
        );
        $this->assertSame("<p>Body text.</p>\n", $plain->refresh()->content);
        $this->assertSame($html, $other->refresh()->content);
    }
}
