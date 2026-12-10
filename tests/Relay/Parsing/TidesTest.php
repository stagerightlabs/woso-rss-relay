<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Tides;
use Tests\TestCase;

class TidesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_tides_index()
    {
        Http::fake(['*' => Http::response($this->stub('tides.html'))]);
        $parser = new Tides();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(6, $entries);
        $this->assertEquals('https://www.tidesfc.ca/news/halifax-tides-fc-brings-back-17-players-for-2027-season', $entries->first()->url);
        $this->assertEquals('halifax-tides-fc-brings-back-17-players-for-2027-season', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_entries()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Tides())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_tides_article()
    {
        Http::fake(['*' => Http::response($this->stub('tides-article.html'))]);
        $parser = new Tides();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Halifax Tides FC brings back 17 players for 2027 season', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('halifax-tides', $article->site);
        $this->assertEquals('<p><img src="https://assets.nsl.ca/nsl-prod/admin/Roster-Header_Web.jpg" alt="Halifax Tides FC brings back 17 players for 2027 season" /></p>

<p>A familiar group returns as the Tides look to keep rising in their third season</p>
<p>Halifax Tides FC has announced Wednesday that 17 players will return for the 2027 Northern Super League season.</p>
', $article->summary);
        $this->assertEquals('Halifax Tides FC', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-02T00:00:00+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><div class="news-article"><h3>A title</h3><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Tides())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        $html = '<html><body><div class="news-article"><div class="text-tag">December 10, 2026</div><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find article title');
        (new Tides())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
