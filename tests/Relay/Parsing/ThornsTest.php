<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Thorns;
use Tests\TestCase;

class ThornsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_thorns_index()
    {
        Http::fake(['*' => Http::response($this->stub('thorns.html'))]);
        $parser = new Thorns();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(12, $entries);
        $this->assertEquals('https://www.thorns.com/news/portland-thorns-announce-end-of-season-roster-decisions', $entries->first()->url);
        $this->assertEquals('portland-thorns-announce-end-of-season-roster-decisions', $entries->first()->key);
    }

    #[Test]
    public function it_can_parse_a_thorns_article()
    {
        Http::fake(['*' => Http::response($this->stub('thorns-article.html'))]);
        $parser = new Thorns();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);
        $expected = <<<HTML
        <p><img src="https://cdn.prod.website-files.com/66639c7ab3a5a58aa7e1fb30/6b11cd61c0bcf93174457997_Roster%20Decisions%202026.png" alt="Portland Thorns Announce End of Season Roster Decisions" /></p>\n
        <p>PORTLAND, Ore. (December 4, 2026) – The Portland Thorns announced today end of season roster decisions following a 2026 season that saw the Club qualify for the NWSL Playoffs a league-best 10th consecutive time and 12th overall.</p>
        HTML;

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Portland Thorns Announce End of Season Roster Decisions', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('portland-thorns', $article->site);
        $this->assertEquals($expected, $article->summary);
        $this->assertEquals('Portland Thorns', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-04', $article->published_at->format('Y-m-d'));
    }
}
