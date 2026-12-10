<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Wild;
use Tests\TestCase;

class WildTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_wild_index()
    {
        Http::fake(['*' => Http::response($this->stub('wild.html'))]);
        $parser = new Wild();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $url = 'https://www.calgarywildfc.com/news/gritty-calgary-wild-fc-earn-historic-1-0-win-over-afc-toronto/';
        $this->assertCount(6, $entries);
        $this->assertEquals($url, $entries->first()->url);
        $this->assertEquals('gritty-calgary-wild-fc-earn-historic-1-0-win-over-afc-toronto', $entries->first()->key);
        $this->assertEquals($url, $entries->first()->context['url']);
        $this->assertEquals('2026-10-18T19:56:58.000Z', $entries->first()->context['date']);
        $this->assertEquals($entries->count(), $entries->unique('key')->count());
    }

    #[Test]
    public function it_finds_no_entries_when_the_page_has_no_news_cards()
    {
        Http::fake(['*' => Http::response('<html><body><article><p>Not news</p></article></body></html>')]);
        $parser = new Wild();
        $response = Http::get($parser->target());

        $this->assertCount(0, $parser->entries($response));
    }

    #[Test]
    public function it_can_parse_a_wild_article()
    {
        Http::fake(['*' => Http::response($this->stub('wild-article.html'))]);
        $parser = new Wild();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
            'date' => '2026-10-18T19:56:58.000Z',
        ]);
        $expected = <<<HTML
        <p><img src="https://www.calgarywildfc.com/_astro/CalgaryWildFC.BjBdxQy__Z1u7yw8.webp" alt="Gritty Calgary Wild FC Earn Historic 1-0 Win Over AFC Toronto" /></p>\n
        <p>TORONTO— Jorian Baucom struck early while Sarah Keilty-Dilling stood tall under sustained pressure as Calgary Wild FC earned a milestone 1-0 victory over AFC Toronto on Sunday at BMO Field, securing the club’s first win over the Toronto squad.</p>
        <p>Forward Jorian Baucom scored just five minutes into the match, and Calgary’s defense held firm against relentless pressure from the home side to secure the clean sheet. The result gives Alberta’s only professional women’s sports team points in eight of its last nine matches, with just one game remaining in the season.</p>\n
        HTML;

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Gritty Calgary Wild FC Earn Historic 1-0 Win Over AFC Toronto', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('calgary-wild', $article->site);
        $this->assertEquals($expected, $article->summary);
        $this->assertEquals('Calgary Wild FC', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-10-18 19:56:58', $article->published_at->utc()->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function it_reads_the_date_from_the_article_page_as_utc_without_context()
    {
        Http::fake(['*' => Http::response($this->stub('wild-article.html'))]);
        $article = (new Wild())->article(Http::get('example.com'), [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertEquals('2026-10-18 19:56:58', $article->published_at->utc()->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        Http::fake(['*' => Http::response('<html><body><article><header></header><div><p>Body</p></div></article></body></html>')]);

        $this->expectExceptionMessage('Could not find article title');
        (new Wild())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u', 'date' => '2026-10-18T19:56:58.000Z']);
    }
}
