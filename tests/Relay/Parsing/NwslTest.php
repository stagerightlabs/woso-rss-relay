<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Nwsl;
use Relay\Sites\Nwsl as NwslSite;
use Tests\TestCase;

class NwslTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_nwsl_index()
    {
        Http::fake(['*' => Http::response($this->stub('nwsl.json'))]);
        $parser = new Nwsl();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertEquals('https://dapi.nwslsoccer.com/v2/content/en-us/sel-latest-news', $parser->target());
        $this->assertCount(25, $entries);
        $this->assertEquals('https://dapi.nwslsoccer.com/v2/content/en-us/stories/columbus-flight-18th-nwsl-club-reveals-name-crest-and-colors', $entries->first()->url);
        $this->assertEquals('08921e46-12b7-4177-8bfc-b4ff8f6dda40', $entries->first()->key);
        $this->assertEquals($entries->count(), $entries->unique('key')->count());
    }

    #[Test]
    public function it_can_parse_an_nwsl_article()
    {
        Http::fake(['*' => Http::response($this->stub('nwsl-article.json'))]);
        $source = new Nwsl();
        $response = Http::get('example.com');
        $article = $source->article($response);
        $summary = "<p><img src=\"https://images.nwslsoccer.com/image/private/t_ratio21_9-size60/prd/tpidzm2t2wwpdchqt6ny\" alt=\"COLUMBUS FLIGHT: 18TH NWSL CLUB REVEALS NAME, CREST, AND COLORS\" /></p>\n\n"
            . "<p>Columbus, take Flight!</p>\n<p>The Columbus Flight will join Atlanta City FC in the NWSL in 2028. The 18th NWSL club officially debuted its title, crest, and colors.</p>\n<p>Paying homage to the aviation history of Columbus, the Flight weaves in city and state history while inviting fans to ascend together.</p>\n";

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals(NwslSite::slug(), $article->site);
        $this->assertEquals('08921e46-12b7-4177-8bfc-b4ff8f6dda40', $article->key);
        $this->assertEquals('COLUMBUS FLIGHT: 18TH NWSL CLUB REVEALS NAME, CREST, AND COLORS', $article->title);
        $this->assertEquals('https://www.nwslsoccer.com/news/columbus-flight-18th-nwsl-club-reveals-name-crest-and-colors', $article->link);
        $this->assertEquals($summary, $article->summary);
        $this->assertEquals('NWSL Editor', $article->author);
        $this->assertEquals('2026-12-09 14:28:51', $article->published_at->utc()->format('Y-m-d H:i:s'));

        $this->assertStringContainsString("<p>Columbus, take Flight!</p>\n", $article->content);
        $this->assertStringContainsString('<img src="https://images.nwslsoccer.com/image/private/t_ratio21_9-size60/prd/tpidzm2t2wwpdchqt6ny"', $article->content);
    }

    #[Test]
    public function it_keeps_every_content_section_in_order()
    {
        Http::fake(['*' => Http::response($this->stub('nwsl-multipart-article.json'))]);
        $source = new Nwsl();
        $response = Http::get('example.com');
        $article = $source->article($response);

        $first = strpos($article->content, '<p>Have yourself a year, Temwa Chawinga.');
        $second = strpos($article->content, '<p>In her first two seasons in the NWSL, Chawinga earned back-to-back MVP');
        $third = strpos($article->content, '<p>That includes Chawinga’s native Malawi.');

        $this->assertNotFalse($first);
        $this->assertNotFalse($second);
        $this->assertNotFalse($third);
        $this->assertTrue($first < $second && $second < $third);
        $this->assertEquals('TEMWA CHAWINGA NAMED AFRICAN PLAYER OF THE YEAR', $article->title);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        Http::fake(['*' => Http::response(['_entityId' => 'k', 'slug' => 's', 'title' => 'A title', 'parts' => []])]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Nwsl())->article(Http::get('example.com'));
    }

    #[Test]
    public function it_parses_an_article_without_a_thumbnail()
    {
        Http::fake(['*' => Http::response([
            '_entityId' => 'k',
            'slug' => 's',
            'title' => 'A title',
            'contentDate' => '2026-12-09T14:28:51.891Z',
            'summary' => "Goals & <assists>\n\nA second line.",
            'parts' => [['type' => 'markdown', 'content' => 'Body text.']],
        ])]);

        $article = (new Nwsl())->article(Http::get('example.com'));

        $this->assertEquals("<p>Body text.</p>\n", $article->content);
        $this->assertEquals("<p>Goals &amp; &lt;assists&gt;</p>\n<p>A second line.</p>\n", $article->summary);
    }
}
