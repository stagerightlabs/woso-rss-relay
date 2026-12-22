<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FixtureCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->directory = sys_get_temp_dir() . '/relay-fixtures-' . uniqid();
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->directory);

        parent::tearDown();
    }

    #[Test]
    public function it_saves_html_fixtures()
    {
        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html'), 200, ['Content-Type' => 'text/html; charset=utf-8']),
            'www.thorns.com/news/*' => Http::response($this->stub('thorns-article.html'), 200, ['Content-Type' => 'text/html; charset=utf-8']),
        ]);

        $this->artisan('relay:fixture', ['site' => 'portland-thorns', '--path' => $this->directory])
            ->expectsOutputToContain('ThornsTest.php')
            ->assertSuccessful();

        $this->assertSame(['thorns-article.html', 'thorns.html'], $this->written());
        $this->assertSame($this->stub('thorns.html'), file_get_contents("{$this->directory}/thorns.html"));
        $this->assertSame($this->stub('thorns-article.html'), file_get_contents("{$this->directory}/thorns-article.html"));
    }

    #[Test]
    public function it_saves_json_fixtures()
    {
        Http::fake([
            'dapi.nwslsoccer.com/v2/content/en-us/sel-latest-news' => Http::response($this->stub('nwsl.json'), 200, ['Content-Type' => 'application/json; charset=utf-8']),
            'dapi.nwslsoccer.com/*' => Http::response($this->stub('nwsl-article.json'), 200, ['Content-Type' => 'application/json; charset=utf-8']),
        ]);

        $this->artisan('relay:fixture', ['site' => 'nwsl', '--path' => $this->directory])->assertSuccessful();

        $this->assertSame(['nwsl-article.json', 'nwsl.json'], $this->written());
    }

    #[Test]
    public function it_saves_the_chosen_entry()
    {
        Http::fake([
            'www.thorns.com/news?*' => Http::response($this->stub('thorns.html')),
            'www.thorns.com/news/portland-thorns-announce-end-of-season-roster-decisions' => Http::response('first'),
            'www.thorns.com/news/*' => Http::response('second'),
        ]);

        $this->artisan('relay:fixture', ['site' => 'portland-thorns', '--entry' => 1, '--path' => $this->directory])->assertSuccessful();

        $this->assertSame('second', file_get_contents("{$this->directory}/thorns-article.html"));
    }

    #[Test]
    public function it_keeps_the_index_when_it_has_no_entries()
    {
        Http::fake(['www.thorns.com/*' => Http::response('<html><body></body></html>')]);

        $this->artisan('relay:fixture', ['site' => 'portland-thorns', '--path' => $this->directory])
            ->expectsOutputToContain('no article was saved')
            ->assertFailed();

        $this->assertSame(['thorns.html'], $this->written());
    }

    #[Test]
    public function it_writes_nothing_on_an_error_response()
    {
        Http::fake(['www.thorns.com/*' => Http::response('', 503)]);

        $this->artisan('relay:fixture', ['site' => 'portland-thorns', '--path' => $this->directory])
            ->expectsOutputToContain('Received a 503 response')
            ->assertFailed();

        $this->assertSame([], $this->written());
    }

    #[Test]
    public function it_refuses_to_run_in_production()
    {
        Http::fake();
        $this->app->detectEnvironment(fn() => 'production');

        $this->artisan('relay:fixture', ['site' => 'portland-thorns', '--path' => $this->directory])
            ->expectsOutputToContain('cannot run in production')
            ->assertFailed();

        Http::assertNothingSent();
        $this->assertSame([], $this->written());
    }

    /**
     * The sorted names of the files written to the fixture directory.
     *
     * @return list<string>
     */
    private function written(): array
    {
        $files = glob("{$this->directory}/*") ?: [];
        $names = array_map('basename', $files);
        sort($names);

        return $names;
    }
}
