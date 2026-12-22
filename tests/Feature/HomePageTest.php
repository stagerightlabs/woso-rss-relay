<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Relay\Sites\Catalog;
use Relay\Sites\Category;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    #[Test]
    public function it_orders_the_sections_by_title()
    {
        $titles = Catalog::grouped()->keys()->map(fn(string $key) => Category::from($key)->title())->all();

        $this->assertSame(collect($titles)->sort()->values()->all(), $titles);
        $this->get('/')->assertOk()->assertSeeInOrder($titles);
    }

    #[Test]
    public function it_offers_a_copy_button_for_each_feed()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-copy="' . route('feed', 'portland-thorns') . '"', false)
            ->assertSee('aria-label="Copy Relay RSS URL for Portland Thorns"', false);
    }

    #[Test]
    public function it_links_to_the_about_page_and_feed_requests_from_the_footer()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="' . route('about') . '"', false)
            ->assertSee('href="https://github.com/stagerightlabs/woso-rss-relay/issues/new/choose"', false);
    }
}
