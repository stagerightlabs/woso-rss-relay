<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Roses;
use Tests\TestCase;

class RosesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_roses_index()
    {
        Http::fake(['*' => Http::response($this->stub('roses.html'))]);
        $parser = new Roses();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(6, $entries);
        $this->assertEquals('https://en.rosesmtl.ca/news/the-roses-bring-back-anna-heilferty-for-the-2027-season', $entries->first()->url);
        $this->assertEquals('the-roses-bring-back-anna-heilferty-for-the-2027-season', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_entries()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Roses())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_roses_article()
    {
        Http::fake(['*' => Http::response($this->stub('roses-article.html'))]);
        $parser = new Roses();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('THE ROSES BRING BACK ANNA HEILFERTY FOR THE 2027 SEASON', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('montreal-roses', $article->site);
        $this->assertEquals('<p><img src="https://assets.nsl.ca/nsl-prod/montreal/contract-renewal-AH77-EN-1920x1080.jpg" alt="THE ROSES BRING BACK ANNA HEILFERTY FOR THE 2027 SEASON" /></p>

<p>Montreal, December 1, 2026 – The Montréal Roses are pleased to announce that the club has exercised Anna Heilferty’s contract option for the 2027 season. Having joined the club last September, the American defender will continue her journey in Montreal after helping the team reach the Northern Super League (NSL) Championship Final.</p>
<p>Originally from Falls Church, Virginia, Heilferty brings extensive experience in professional soccer across North America. Her professional career began in 2021 when she was selected 19th overall by the Washington Spirit in the National Women’s Soccer League (NWSL) Draft. She became the first player in Boston University history to be drafted into the league.</p>
', $article->summary);
        $this->assertEquals('Montreal Roses FC', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-03T00:00:00+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><div class="news-article"><h3>A title</h3><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Roses())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        $html = '<html><body><div class="news-article"><div class="text-tag">December 10, 2026</div><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find article title');
        (new Roses())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
