<?php

declare(strict_types=1);

namespace Tests\Relay\Parsing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Parsing\Royals;
use Tests\TestCase;

class RoyalsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_parse_the_royals_index()
    {
        Http::fake(['*' => Http::response($this->stub('royals.html'))]);
        $parser = new Royals();
        $response = Http::get($parser->target());
        $entries = $parser->entries($response);

        $this->assertCount(24, $entries);
        $this->assertEquals('https://www.rsl.com/utahroyals/news/coachella-valley-invitational-announces-match-schedule-for-2027', $entries->first()->url);
        $this->assertEquals('coachella-valley-invitational-announces-match-schedule-for-2027', $entries->first()->key);
    }

    #[Test]
    public function it_logs_an_error_when_the_index_has_no_stories()
    {
        Log::shouldReceive('error')->once();
        Http::fake(['*' => Http::response('<html><body></body></html>')]);

        $this->assertCount(0, (new Royals())->entries(Http::get('example.com')));
    }

    #[Test]
    public function it_can_parse_a_royals_article()
    {
        Http::fake(['*' => Http::response($this->stub('royals-article.html'))]);
        $parser = new Royals();
        $response = Http::get('example.com');
        $article = $parser->article($response, [
            'key' => 'this-is-a-key',
            'url' => 'http://example.com/path/to/article',
        ]);

        $this->assertInstanceOf(Article::class, $article);
        $this->assertEquals('Coachella Valley Invitational Announces Match Schedule for 2027', $article->title);
        $this->assertEquals('this-is-a-key', $article->key);
        $this->assertEquals('utah-royals', $article->site);
        $this->assertEquals('<p><img src="https://images.mlssoccer.com/image/private/t_editorial_landscape_8_desktop_mobile/f_png/mls-rsl/wclzwyftshmvjfq8hzhr.png" alt="Coachella Valley Invitational Announces Match Schedule for 2027" /></p>

<p>Media Credential Application Process Now Open</p>
<p>INDIO (Dec. 9, 2026) – The Coachella Valley Invitational (CVI) powered by Fundamental today announced its 2027 Major League Soccer (MLS) and National Women\'s Soccer League (NWSL) match schedule. Featuring six NWSL matches and 12 MLS matches, a historic same-day appearance by San Diego Wave FC and San Diego FC, and the addition of the Chicago Fire to the MLS field, the 2027 event will bring together some of the sport\'s biggest clubs and stars at the Empire Polo Club in Indio, Calif.</p>
', $article->summary);
        $this->assertEquals('Utah Royals', $article->author);
        $this->assertEquals('http://example.com/path/to/article', $article->link);
        $this->assertEquals('2026-12-10T22:15:11+00:00', $article->published_at->toIso8601String());
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_date()
    {
        $html = '<html><body><h1 class="oc-c-article__title">A title</h1><div class="oc-c-body-part oc-c-body-part--text"><p>Body</p></div></body></html>';
        Http::fake(['*' => Http::response($html)]);

        $this->expectExceptionMessage('Could not find publication date');
        (new Royals())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }

    #[Test]
    public function it_fails_loudly_when_the_article_has_no_title()
    {
        Http::fake(['*' => Http::response('<html><body><p data-datetime="12/10/2026 15:56:47"></p></body></html>')]);

        $this->expectExceptionMessage('Could not find article title');
        (new Royals())->article(Http::get('example.com'), ['key' => 'k', 'url' => 'u']);
    }
}
