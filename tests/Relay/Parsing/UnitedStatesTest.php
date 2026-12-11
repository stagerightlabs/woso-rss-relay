<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\UnitedStates;
use Tests\TestCase;

class UnitedStatesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_uswnt_stories()
    {
        Http::fake(['*' => Http::response($this->stub('united-states.html'))]);
        $parser = new UnitedStates();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(24, $entries);
        $this->assertEquals('https://www.ussoccer.com/stories/2026/12/uswnt/how-to-watch-2027-fifa-womens-world-cup-draw-brazil-netflix', $entries->first()->url);
        $this->assertEquals('how-to-watch-2027-fifa-womens-world-cup-draw-brazil-netflix', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_stories()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new UnitedStates())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_uswnt_article()
    {
        Http::fake(['*' => Http::response($this->stub('united-states-article.html'))]);
        $parser = new UnitedStates();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('How to Watch: 2027 FIFA Women’s World Cup Draw', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('us-soccer', $article->site);
        $this->assertEquals('<p><img src="https://content.ussoccer.com/media/images/oyf3dba6/production/3f7d12da11ae07deaffcbbcdf7f76432915139cb-5372x3582.jpg?w=1062&fit=max&auto=format" alt="How to Watch: 2027 FIFA Women’s World Cup Draw" /></p>

<p>The 2027 FIFA Women’s World Cup Draw is set to take place on Friday, Dec. 11 at the Museum of Modern Art in Rio de Janeiro, Brazil. The 32 teams will be divided into eight groups, shaping the opening phase of the biggest tournament in women’s soccer.</p>
<p>READ MORE: Everything You Need to Know About the 2027 FIFA Women’s World Cup Draw</p>
<p>The Final Draw will be streamed live on Netflix, the official streaming platform for the 2027 FIFA Women’s World Cup in the United States and Canada. Draw coverage will start at 10:30 a.m. ET on Dec. 11 in English, Spanish and French. Fans just need an active Netflix subscription to watch; the live event is available to stream with all plans. Fans outside the U.S. and Canada can find streaming information here.</p>
', $article->summary);
        $this->assertEquals('US Soccer', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-10T00:00:00+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_reads_the_body_of_stories_wrapped_in_a_text_block()
    {
        $html = '<html><body><div class="P1Story_wrap__X1"><h1>A title</h1><div class="P1Story_meta__X2"><time>August 11, 2025</time></div></div>'
            . '<div class="TextBlock_container__X3"><div class="prose"><p>First.</p><p></p><p>Second.</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $article = (new UnitedStates())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);

        $this->assertEquals("<p>First.</p>\n<p>Second.</p>\n", $article->summary);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><div class="P1Story_wrap__X1"><h1>A title</h1></div><div class="prose"><p>Body</p></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new UnitedStates())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        $html = '<html><body><div class="P1Story_meta__X2"><time>December 10, 2026</time></div><div class="prose"><p>Body</p></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find article title');
        (new UnitedStates())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
