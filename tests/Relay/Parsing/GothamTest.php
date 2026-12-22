<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Gotham;
use Relay\Sites\GothamFC;
use Tests\TestCase;

class GothamTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_gotham_index_page()
    {
        Http::fake(['*' => Http::response($this->stub('gotham.html'))]);
        $parser = new Gotham();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $url = 'https://www.gothamfc.com/news/midfielder-talia-sommer-signs-contract-extension-with-gotham-fc';
        $this->assertCount(10, $entries);
        $this->assertEquals($url, $entries->first()->url);
        $this->assertEquals('7d96df3d-77d2-49cf-af47-2ea945f5bea1', $entries->first()->key);
        $this->assertEquals($url, $entries->first()->context['url']);
        $this->assertEquals('2026-12-10T14:59:27.330Z', $entries->first()->context['date']);
        $this->assertEquals($entries->count(), $entries->unique('key')->count());
    }

    #[Test]
    public function it_finds_no_entries_when_the_page_has_no_news_records()
    {
        Http::fake(['*' => Http::response('<html><body>Nothing here</body></html>')]);
        $parser = new Gotham();
        $response = Http::get($parser->target());

        $this->assertCount(0, $parser->entries($response));
    }

    #[Test]
    public function it_can_parse_a_gotham_article()
    {
        Http::fake(['*' => Http::response($this->stub('gotham-article.html'))]);
        $parser = new Gotham();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
            'date' => '2026-12-10T14:59:27.330Z',
        ]);

        $summary = "JERSEY CITY, N.J. (Dec. 10, 2026) - Gotham FC midfielder Talia Sommer has signed a contract extension through the end of 2028, the club announced Thursday in partnership with Dove.";

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals(GothamFC::slug(), $article->site);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('Midfielder Talia Sommer Signs Contract Extension with Gotham FC', $article->title);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertStringStartsWith('<p><img src="https://cdn.sanity.io/images/8mpkhoms/production/0e2bf370d296ecbbb336d303e8f690a88b930e95-1320x880.png?w=1200&q=75"', $article->summary);
        $this->assertStringEndsWith("<p>{$summary}</p>\n", $article->summary);
        $this->assertEquals('Gotham FC', $article->author);
        $this->assertEquals('2026-12-10 14:59:27', $article->published_at->format('Y-m-d H:i:s'));

        $this->assertStringContainsString("<p><strong>JERSEY CITY, N.J. </strong>(<strong>Dec. 10, 2026</strong>) - Gotham FC midfielder Talia Sommer", $article->content);
        $this->assertStringContainsString('<img src="https://cdn.sanity.io/images/8mpkhoms/production/0e2bf370d296ecbbb336d303e8f690a88b930e95-1320x880.png?w=1200&q=75"', $article->content);
    }
}
