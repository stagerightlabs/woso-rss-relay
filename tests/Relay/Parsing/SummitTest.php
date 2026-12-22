<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Parsing\Summit;
use Relay\Sites\DenverSummit;
use Tests\TestCase;

class SummitTest extends TestCase
{
    private const URL = 'https://www.denversummitfc.com/news/uswnt/lindsey-heaps-and-ayo-oke-named-to-final-u-s-womens-national-team-roster-for-january-camp/';

    #[Test]
    public function it_can_parse_the_summit_index()
    {
        Http::fake(['*' => Http::response($this->stub('summit.html'))]);
        $parser = new Summit();
        $entries = $parser->entries(Http::get($parser->target()));

        $this->assertCount(10, $entries);
        $this->assertEquals(self::URL, $entries->first()->url);
        $this->assertEquals('2659', $entries->first()->key);
        $this->assertEquals('2026-12-17T13:02:10-07:00', $entries->first()->context['date']);
        $this->assertEquals($entries->count(), $entries->unique('key')->count());
    }

    #[Test]
    public function it_can_parse_a_summit_article()
    {
        Http::fake(['*' => Http::response($this->stub('summit-article.html'))]);
        $article = (new Summit())->article(Http::get('example.com'), [
            'url' => self::URL,
            'key' => '2659',
            'date' => '2026-12-17T13:02:10-07:00',
        ]);

        $this->assertEquals(DenverSummit::slug(), $article->site);
        $this->assertEquals('2659', $article->key);
        $this->assertEquals(self::URL, $article->link);
        $this->assertEquals('Lindsey Heaps and Ayo Oke Named to Final U.S. Women’s National Team Roster For January Camp', $article->title);
        $this->assertEquals('Denver Summit FC', $article->author);
        $this->assertStringStartsWith('<p><img src="https://www.denversummitfc.com/app/uploads/2026/12/january-camp-16x9-1-1600x900.jpg"', $article->summary);
        $this->assertStringContainsString('<p>Denver Summit FC co-captain Lindsey Heaps', $article->summary);
        $this->assertEquals('2026-12-17 20:02:10', $article->published_at->format('Y-m-d H:i:s'));
        $this->assertStringStartsWith('<p><img src="https://www.denversummitfc.com/app/uploads/2026/12/january-camp-16x9-1-1600x900.jpg"', $article->content);
        $this->assertStringContainsString('Ayo Oke', $article->content);
        $this->assertStringNotContainsString('class=', $article->content);
    }

    #[Test]
    public function it_takes_each_text_block_once_and_in_order()
    {
        Http::fake(['*' => Http::response(<<<'HTML'
        <h1 itemprop="headline">A title</h1>
        <div itemprop="articleBody"><div><h4>Heading</h4><p class="x">First.</p></div>
        <div><ul><li><p>Item</p></li></ul><p> </p></div></div>
        HTML)]);

        $article = (new Summit())->article(Http::get('example.com'), ['url' => 'u', 'key' => 'k', 'date' => '2026-12-01T00:00:00Z']);

        $this->assertEquals("<h4>Heading</h4>\n<p>First.</p>\n<ul><li><p>Item</p></li></ul>", $article->content);
        // Without a hero image the summary is the paragraph alone.
        $this->assertEquals("<p>First.</p>\n", $article->summary);
    }

    #[Test]
    public function it_logs_an_index_with_no_cards()
    {
        Log::spy();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Summit())->entries(Http::get('example.com')));
        Log::shouldHaveReceived('error')->once();
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_headline()
    {
        Http::fake(['*' => Http::response('<div itemprop="articleBody"><p>Body.</p></div>')]);

        $this->expectExceptionMessage('Could not find article title');
        (new Summit())->article(Http::get('example.com'), ['url' => 'u', 'key' => 'k']);
    }
}
