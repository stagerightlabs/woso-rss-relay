<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Rise;
use Tests\TestCase;

class RiseTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_rise_index()
    {
        Http::fake(['*' => Http::response($this->stub('rise.html'))]);
        $parser = new Rise();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(6, $entries);
        $this->assertEquals('https://www.vanrisefc.com/news/five-vancouver-rise-fc-academy-players-called-up-for-canada-u-16-camp-2', $entries->first()->url);
        $this->assertEquals('five-vancouver-rise-fc-academy-players-called-up-for-canada-u-16-camp-2', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_entries()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Rise())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_rise_article()
    {
        Http::fake(['*' => Http::response($this->stub('rise-article.html'))]);
        $parser = new Rise();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Five Vancouver Rise FC Academy players called up for Canada U-16 camp', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('vancouver-rise', $article->site);
        $this->assertEquals('<p><img src="https://assets.nsl.ca/nsl-prod/vancouver/7-4.png" alt="Five Vancouver Rise FC Academy players called up for Canada U-16 camp" /></p>

<p>VANCOUVER, BC (December 3, 2025) - Five Vancouver Rise FC Academy players have been selected to participate in Canada Women’s U-16 annual talent identification camp.</p>
<p>Ava Anderson, Jacquie Cuthill, Bo Dunn, Grace Robson and Myah Wilson have all been selected for the camp, which takes place from December 6 to December 12 in Laval, Québec, as Canada builds towards the 2027 Concacaf Women’s U-17 Qualifiers and a new FIFA U-17 Women’s World Cup cycle.</p>
', $article->summary);
        $this->assertEquals('Vancouver Rise FC', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-03T00:00:00+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><div class="news-article"><h3>A title</h3><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Rise())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        $html = '<html><body><div class="news-article"><div class="text-tag">December 10, 2026</div><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find article title');
        (new Rise())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
