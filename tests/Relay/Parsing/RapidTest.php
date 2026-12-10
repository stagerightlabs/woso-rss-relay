<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Rapid;
use Tests\TestCase;

class RapidTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_rapid_index()
    {
        Http::fake(['*' => Http::response($this->stub('rapid.html'))]);
        $parser = new Rapid();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(6, $entries);
        $this->assertEquals('https://www.rapidfc.ca/news/ottawa-rapid-fc-builds-on-strong-foundation-heading-into-2027-season', $entries->first()->url);
        $this->assertEquals('ottawa-rapid-fc-builds-on-strong-foundation-heading-into-2027-season', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_entries()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Rapid())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_rapid_article()
    {
        Http::fake(['*' => Http::response($this->stub('rapid-article.html'))]);
        $parser = new Rapid();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('OTTAWA RAPID FC BUILDS ON STRONG FOUNDATION HEADING INTO 2027 SEASON', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('ottawa-rapid', $article->site);
        $this->assertEquals('<p><img src="https://assets.nsl.ca/nsl-prod/ottawa/website-headshots.png" alt="OTTAWA RAPID FC BUILDS ON STRONG FOUNDATION HEADING INTO 2027 SEASON" /></p>

<p>OTTAWA, ON – December 4, 2026 – Ottawa Rapid FC has extended the contracts of Nicola Golen, Hannah Chown and Kayla Adamek, reinforcing a core group of nine returning players who will form the foundation of the club’s squad for the 2027 Northern Super League (NSL) season under Head Coach Carmelina Moscato.</p>
<p>Having reached the playoffs in each of its first two seasons, Ottawa enters 2027 with established leadership, international experience, league-leading performers and exciting emerging talent. The club is building on its early competitive successes with a clear sporting direction and the ambition to compete for championships.</p>
', $article->summary);
        $this->assertEquals('Ottawa Rapid FC', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-04T00:00:00+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><div class="news-article"><h3>A title</h3><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Rapid())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        $html = '<html><body><div class="news-article"><div class="text-tag">December 10, 2026</div><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find article title');
        (new Rapid())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
