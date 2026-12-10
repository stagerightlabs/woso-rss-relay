<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Dash;
use Tests\TestCase;

class DashTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_dash_index()
    {
        Http::fake(['*' => Http::response($this->stub('dash.html'))]);
        $parser = new Dash();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(18, $entries);
        $this->assertEquals('https://www.houstondynamofc.com/houstondash/news/houston-dash-sign-forward-makenzy-robbe-to-a-contract-extension', $entries->first()->url);
        $this->assertEquals('houston-dash-sign-forward-makenzy-robbe-to-a-contract-extension', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_stories()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Dash())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_dash_article()
    {
        Http::fake(['*' => Http::response($this->stub('dash-article.html'))]);
        $parser = new Dash();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Houston Dash sign Forward Makenzy Robbe to a Contract Extension', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('houston-dash', $article->site);
        $this->assertEquals('<p><img src="https://images.mlssoccer.com/image/private/t_editorial_landscape_8_desktop_mobile/f_png/mls-hou/kncc4u54vfgxrdy0ozqa.png" alt="Houston Dash sign Forward Makenzy Robbe to a Contract Extension" /></p>

<p>HOUSTON (Dec. 10, 2026) - The Houston Dash and forward Makenzy Robbe agreed to a contract extension through the 2027 NWSL season, the club announced today.</p>
<p>“We are thrilled to have Makenzy remain in Houston. She is an experienced competitor who brings a wealth of knowledge and a winning mentality to our group,” said Angela Hucles Mangano, President of Women’s Soccer. "Makenzy\'s determination and commitment throughout her journey back to the field has been tremendous to witness this year. We look forward to seeing her back on the field at Shell Energy Stadium soon and having her play a key role for the team in 2027."</p>
', $article->summary);
        $this->assertEquals('Houston Dash', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-10T15:56:47+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><h1 class="oc-c-article__title">A title</h1><div class="oc-c-body-part oc-c-body-part--text"><p>Body</p></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Dash())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        Http::fake(['*' => Http::response('<html><body><p data-datetime="12/10/2026 15:56:47"></p></body></html>')]);

        $this->expectExceptionMessage('Could not find article title');
        (new Dash())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
