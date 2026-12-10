<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Current;
use Tests\TestCase;

class CurrentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_current_index()
    {
        Http::fake(['*' => Http::response($this->stub('current.html'))]);
        $parser = new Current();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(25, $entries);
        $this->assertEquals('https://www.kansascitycurrent.com/news/kansas-city-current-to-open-2027-coachella-valley-invitation', $entries->first()->url);
        $this->assertEquals('kansas-city-current-to-open-2027-coachella-valley-invitation', $entries->first()->key);
        $this->assertEquals($entries->count(), $entries->unique('key')->count());
    }

    #[Test]
    public function it_can_parse_a_current_article()
    {
        Http::fake(['*' => Http::response($this->stub('current-article.html'))]);
        $parser = new Current();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);
        $expected = <<<HTML
        <p><img src="https://www.kansascitycurrent.com/assets/images/processed/NoCrop_1000x1000/ea2fee1b5323443fa975b2e9291b87b1.png" alt="Kansas City Current to Open 2027 Coachella Valley Invitational Against Utah Royals FC" /></p>\n
        <p>KANSAS CITY (Dec. 10, 2026) – The Kansas City Current will kick off the 2027 Coachella Valley Invitational (CVI) powered by Fundamental, facing Utah Royals FC on Saturday, Jan. 30 at 1 p.m. CT (11 a.m. PT) at the Empire Polo Club in Indio, California.</p>
        HTML;

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Kansas City Current to Open 2027 Coachella Valley Invitational Against Utah Royals FC', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('kc-current', $article->site);
        $this->assertEquals($expected, $article->summary);
        $this->assertEquals('Kansas City Current', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-10', $article->published_at->format('Y-m-d'));
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><h1 class="news-article-headline">A title</h1><div class="page-modules"><div class="html-area"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Current())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        Http::fake(['*' => Http::response('<html><body><p class="news-article-date">The Latest | Dec 10, 2026</p></body></html>')]);

        $this->expectExceptionMessage('Could not find article title');
        (new Current())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
