<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Relay\Article;
use Relay\Sites\Catalog;
use ReflectionProperty;
use Tests\Doubles\HiddenSite;
use Tests\TestCase;

class HiddenSiteTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, class-string> */
    private array $realSources = [];

    protected function setUp(): void
    {
        parent::setUp();

        $sources = new ReflectionProperty(Catalog::class, 'sources');
        $this->realSources = $sources->getValue();
        $sources->setValue(null, [...$this->realSources, HiddenSite::class]);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Catalog::class, 'sources'))->setValue(null, $this->realSources);

        parent::tearDown();
    }

    #[Test]
    public function it_is_not_listed_on_the_home_page()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Portland Thorns')
            ->assertDontSee('Hidden Club');
    }

    #[Test]
    public function it_stays_in_the_updates_feed()
    {
        $this->get('/feed/updates')->assertOk()->assertSee('Hidden Club', false);
    }

    #[Test]
    public function it_still_serves_its_feed()
    {
        Article::factory()->create(['site' => 'hidden-club', 'title' => 'Still here']);

        $this->get('/feed/hidden-club')->assertOk()->assertSee('Still here', false);
    }
}
