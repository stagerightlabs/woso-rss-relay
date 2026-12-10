<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Nsl;
use Tests\TestCase;

class NslTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_nsl_index()
    {
        Http::fake(['*' => Http::response($this->stub('nsl.html'))]);
        $parser = new Nsl();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(6, $entries);
        $this->assertEquals('https://www.nsl.ca/news/northern-super-league-appoints-melanie-robert-as-vice-president-marketing', $entries->first()->url);
        $this->assertEquals('northern-super-league-appoints-melanie-robert-as-vice-president-marketing', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_entries()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Nsl())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_an_nsl_article()
    {
        Http::fake(['*' => Http::response($this->stub('nsl-article.html'))]);
        $parser = new Nsl();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('NORTHERN SUPER LEAGUE APPOINTS MELANIE ROBERT AS VICE PRESIDENT, MARKETING', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('nsl', $article->site);
        $this->assertEquals('<p><img src="https://assets.nsl.ca/nsl-prod/league/Comms/Press-Releases/031A0093.JPG" alt="NORTHERN SUPER LEAGUE APPOINTS MELANIE ROBERT AS VICE PRESIDENT, MARKETING" /></p>

<p>Marketing leader brings more than 15 years of experience in brand strategy, integrated marketing and audience growth, including leadership roles with FIFA World Cup 2026™ and Destination Ontario.</p>
<p>The Northern Super League (NSL), Canada\'s first professional women\'s soccer league, today announced the appointment of Melanie Robert as Vice President, Marketing, bringing extensive experience in brand building, integrated marketing and audience growth to the League as it enters its next phase of growth.</p>
', $article->summary);
        $this->assertEquals('Northern Super League', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-10T00:00:00+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><div class="news-article"><h3>A title</h3><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Nsl())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        $html = '<html><body><div class="news-article"><div class="text-tag">December 10, 2026</div><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find article title');
        (new Nsl())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
