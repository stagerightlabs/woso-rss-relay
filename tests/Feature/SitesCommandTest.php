<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Relay\Sites\Catalog;
use Tests\Concerns\AddsQuietSite;
use Tests\TestCase;

class SitesCommandTest extends TestCase
{
    use AddsQuietSite;

    #[Test]
    public function it_lists_every_site()
    {
        $this->assertSame(0, Artisan::call('relay:sites'));
        $output = Artisan::output();

        foreach (Catalog::slugs() as $slug) {
            $this->assertMatchesRegularExpression('/\|\s+' . preg_quote($slug, '/') . '\s+\|/', $output);
        }
    }

    #[Test]
    public function it_describes_each_source_type()
    {
        Artisan::call('relay:sites');
        $output = Artisan::output();

        $this->assertMatchesRegularExpression('/\|\s+quiet-club\s+\|\s+none\s+\|/', $output);
        $this->assertMatchesRegularExpression('/\|\s+us-soccer\s+\|\s+parser\s+\|\s+UnitedStates\s+\|/', $output);
        $this->assertMatchesRegularExpression('/\|\s+portland-thorns\s+\|\s+parser\s+\|\s+Thorns\s+\|/', $output);
        $this->assertMatchesRegularExpression('/\|\s+bayfc\s+\|\s+rss\s+\|\s+\|\s+https:\/\/bayfc\.com\/feed\/\s+\|/', $output);
    }
}
