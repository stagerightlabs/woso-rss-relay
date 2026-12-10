<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Toronto;
use Tests\TestCase;

class TorontoTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_toronto_index()
    {
        Http::fake(['*' => Http::response($this->stub('toronto.html'))]);
        $parser = new Toronto();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(6, $entries);
        $this->assertEquals('https://www.afctoronto.ca/news/from-olympic-gold-to-toronto-meet-adriana-leon', $entries->first()->url);
        $this->assertEquals('from-olympic-gold-to-toronto-meet-adriana-leon', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_entries()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Toronto())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_toronto_article()
    {
        Http::fake(['*' => Http::response($this->stub('toronto-article.html'))]);
        $parser = new Toronto();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('From Olympic Gold to Toronto: Meet Adriana Leon', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('afc-toronto', $article->site);
        $this->assertEquals('<p><img src="https://assets.nsl.ca/nsl-prod/admin/SeanPollock_AFC-AdrianaLeon_20261204_0272-Edit.jpg" alt="From Olympic Gold to Toronto: Meet Adriana Leon" /></p>

<p>For Adriana Leon, joining AFC Toronto represents more than the next step in an accomplished professional career. It is a return to where her soccer journey began, an opportunity to play professionally close to home and a chance to contribute to the continued growth of women\'s soccer in Canada.</p>
<p>After more than a decade competing across North America and Europe, the Canadian international is bringing her experience, attacking quality and winning mentality to AFC Toronto ahead of the 2027 Northern Super League season. With 132 appearances and 44 goals for Canada, competing in three FIFA Women\'s World Cups and two Olympic Games, Leon arrives with a career built on determination, resilience and a desire to keep pushing forward.</p>
', $article->summary);
        $this->assertEquals('AFC Toronto', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-10T00:00:00+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><div class="news-article"><h3>A title</h3><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Toronto())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        $html = '<html><body><div class="news-article"><div class="text-tag">December 10, 2026</div><div class="rich-text"><p>Body</p></div></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find article title');
        (new Toronto())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
