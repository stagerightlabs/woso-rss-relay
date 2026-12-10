<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Pride;
use Tests\TestCase;

class PrideTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_pride_index()
    {
        Http::fake(['*' => Http::response($this->stub('pride.html'))]);
        $parser = new Pride();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(18, $entries);
        $this->assertEquals('https://www.orlandocitysc.com/pride/news/orlando-pride-sc-unveils-evolved-brand-identity-featuring-a-new-crest-updated-name-and-club-marks', $entries->first()->url);
        $this->assertEquals('orlando-pride-sc-unveils-evolved-brand-identity-featuring-a-new-crest-updated-name-and-club-marks', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_stories()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Pride())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_pride_article()
    {
        Http::fake(['*' => Http::response($this->stub('pride-article.html'))]);
        $parser = new Pride();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Orlando Pride SC unveils evolved brand identity featuring a new crest, updated name and club marks', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('orlando-pride', $article->site);
        $this->assertEquals('<p><img src="https://images.mlssoccer.com/image/private/t_editorial_landscape_8_desktop_mobile/f_auto/mls-orl/pfefix8ai9acene9i6j3.jpg" alt="Orlando Pride SC unveils evolved brand identity featuring a new crest, updated name and club marks" /></p>

<p>ORLANDO, Fla. (Dec. 8, 2026) — Orlando Pride Soccer Club today unveiled an evolved brand identity featuring a new crest and club marks, along with an updated official name and refreshed primary color palette, at a public drone show held at Inter.co Stadium.</p>
<p>“As we look ahead toward the Club’s future, we wanted our identity to reflect both what has made the Pride special to our community and the vision for where we are going together," said Mark Wilf, Orlando Pride Owner & Chairman. “Our fans are at the heart of this Club, and their feedback shaped every step of this brand evolution as we continue to elevate the Pride into one of the world’s premier women’s soccer clubs.”</p>
', $article->summary);
        $this->assertEquals('Orlando Pride Communications', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-08T23:35:46+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><h1 class="oc-c-article__title">A title</h1><div class="oc-c-body-part oc-c-body-part--text"><p>Body</p></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Pride())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        Http::fake(['*' => Http::response('<html><body><p data-datetime="12/10/2026 15:56:47"></p></body></html>')]);

        $this->expectExceptionMessage('Could not find article title');
        (new Pride())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
