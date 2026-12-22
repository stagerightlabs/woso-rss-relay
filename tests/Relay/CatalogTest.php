<?php

declare(strict_types=1);

namespace Tests\Relay;

use PHPUnit\Framework\Attributes\Test;
use Relay\Sites\Catalog;
use Relay\Sites\PortlandThorns;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    #[Test]
    public function it_finds_a_site_by_slug()
    {
        $this->assertInstanceOf(PortlandThorns::class, Catalog::find('portland-thorns'));
    }

    #[Test]
    public function it_returns_null_for_an_unknown_slug()
    {
        $this->assertNull(Catalog::find('not-a-site'));
    }

    #[Test]
    public function it_lists_every_slug()
    {
        $slugs = Catalog::slugs();

        $this->assertCount(Catalog::all()->count(), $slugs);
        $this->assertContains('portland-thorns', $slugs);
        $this->assertContains('us-soccer', $slugs);
    }

    #[Test]
    public function no_two_sites_share_a_youtube_feed()
    {
        $feeds = Catalog::all()->map(fn($site) => $site->youtube())->filter();

        $this->assertSame([], $feeds->duplicates()->values()->all());
    }
}
