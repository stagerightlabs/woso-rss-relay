<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Courage;
use Relay\Sites\NorthCarolinaCourage;
use Tests\TestCase;

class CourageTest extends TestCase
{
    #[Test]
    public function it_can_parse_the_courage_index()
    {
        Http::fake(['*' => Http::response($this->stub('courage.json'))]);
        $parser = new Courage();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertEquals('https://dapi.nccourage.com/v2/content/en-us/sel-latest-news', $parser->target());
        $this->assertCount(20, $entries);
        $this->assertEquals('https://dapi.nccourage.com/v2/content/en-us/stories/give-the-gift-of-courage-the-2026-holiday-gift-guide', $entries->first()->url);
        $this->assertEquals('116be14d-edf0-4356-90f1-30ca6630aaa7', $entries->first()->key);
        $this->assertEquals($entries->count(), $entries->unique('key')->count());
    }

    #[Test]
    public function it_can_parse_a_courage_article()
    {
        Http::fake(['*' => Http::response($this->stub('courage-article.json'))]);
        $response = Http::get('example.com');
        $article = (new Courage())->article($response);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals(NorthCarolinaCourage::slug(), $article->site);
        $this->assertEquals('116be14d-edf0-4356-90f1-30ca6630aaa7', $article->key);
        $this->assertEquals('Give the Gift of Courage: The 2026 Holiday Gift Guide', $article->title);
        $this->assertEquals('https://www.nccourage.com/news/give-the-gift-of-courage-the-2026-holiday-gift-guide', $article->link);
        $this->assertStringStartsWith('<p><img src="https://images.nccourage.com/image/private/t_ratio21_9-size60/prd/sl7dnakvmdykq2xwa8e6"', $article->summary);
        $this->assertStringContainsString('<p>With the holidays right around the corner', $article->summary);
        $this->assertEquals('Tiffany Bediner', $article->author);
        $this->assertEquals('2026-12-21 21:12:05', $article->published_at->utc()->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('<img src="https://images.nccourage.com/image/private/t_ratio21_9-size60/prd/sl7dnakvmdykq2xwa8e6"', $article->content);
        $this->assertStringContainsString('<p>With the holidays right around the corner', $article->content);
    }

    #[Test]
    public function it_names_the_club_when_an_article_has_no_author()
    {
        Http::fake(['*' => Http::response([
            '_entityId' => 'k',
            'slug' => 's',
            'title' => 'A title',
            'contentDate' => '2026-12-09T14:28:51.891Z',
            'parts' => [['type' => 'markdown', 'content' => 'Body text.']],
        ])]);

        $article = (new Courage())->article(Http::get('example.com'));

        $this->assertEquals('NC Courage', $article->author);
        $this->assertEquals("<p>Body text.</p>\n", $article->content);
    }

    #[Test]
    public function it_logs_an_index_with_no_entries()
    {
        Log::spy();
        Http::fake(['*' => Http::response(['message' => 'changed'])]);

        $entries = (new Courage())->entries(Http::get('example.com'));

        $this->assertCount(0, $entries);
        Log::shouldHaveReceived('error')->once();
    }
}
