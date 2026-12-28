<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Parsing\Atlanta;
use Relay\Sites\AtlantaCity;
use Tests\TestCase;

class AtlantaTest extends TestCase
{
    private const URL = 'https://www.atlcty.com/news/beverly-yanez-named-head-coach-of-atlanta-city-fc';

    private const KEY = 'beverly-yanez-named-head-coach-of-atlanta-city-fc';

    #[Test]
    public function it_can_parse_the_atlanta_index()
    {
        Http::fake(['*' => Http::response($this->stub('atlanta.html'))]);
        $parser = new Atlanta();
        $entries = $parser->entries(Http::get($parser->target()));

        $this->assertCount(10, $entries);
        $this->assertEquals(self::URL, $entries->first()->url);
        $this->assertEquals(self::KEY, $entries->first()->key);
        $this->assertEquals($entries->count(), $entries->unique('key')->count());
    }

    #[Test]
    public function it_can_parse_an_atlanta_article()
    {
        Http::fake(['*' => Http::response($this->stub('atlanta-article.html'))]);
        $article = (new Atlanta())->article(Http::get('example.com'), ['url' => self::URL, 'key' => self::KEY]);

        $this->assertEquals(AtlantaCity::slug(), $article->site);
        $this->assertEquals(self::KEY, $article->key);
        $this->assertEquals(self::URL, $article->link);
        $this->assertEquals('Beverly Yanez Named Head Coach of Atlanta City FC', $article->title);
        $this->assertEquals('Atlanta City FC Communications', $article->author);
        $this->assertStringStartsWith('<p><img src="https://cdn.prod.website-files.com/', $article->summary);
        $this->assertStringContainsString('<p>Following an extensive search', $article->summary);
        $this->assertEquals('2026-12-10 05:00:00', $article->published_at->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('Noemi-Rae and Cali', $article->content);
        $this->assertStringNotContainsString('class=', $article->content);
    }

    #[Test]
    public function it_leaves_out_blank_blocks()
    {
        Http::fake(['*' => Http::response(<<<HTML
        <meta charset="utf-8">
        <div class="article--title"><h1>A title</h1></div>
        <div class="article-author-date--wrapper"><div>December 1, 2026</div></div>
        <div class="article--body"><p>\u{200D}</p><p class="x">First.</p><ul id="y"><li>Item</li></ul></div>
        HTML)]);

        $article = (new Atlanta())->article(Http::get('example.com'), ['url' => 'u', 'key' => 'k']);

        $this->assertEquals("<p>First.</p>\n<ul><li>Item</li></ul>", $article->content);
        $this->assertEquals("<p>First.</p>\n", $article->summary);
        $this->assertEquals('Atlanta City FC', $article->author);
    }

    #[Test]
    public function it_logs_an_index_with_no_cards()
    {
        Log::spy();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Atlanta())->entries(Http::get('example.com')));
        Log::shouldHaveReceived('error')->once();
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_headline()
    {
        Http::fake(['*' => Http::response('<div class="article--body"><p>Body.</p></div>')]);

        $this->expectExceptionMessage('Could not find article title');
        (new Atlanta())->article(Http::get('example.com'), ['url' => 'u', 'key' => 'k']);
    }
}
