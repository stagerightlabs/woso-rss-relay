<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Relay\Sites\AngelCity;
use Relay\Sites\DenverSummit;
use Relay\Sites\GothamFC;
use Relay\Sites\NorthCarolinaCourage;
use Tests\TestCase;

class SiteComponentTest extends TestCase
{
    #[Test]
    public function it_notes_when_a_club_has_no_news_feed()
    {
        foreach ([new NorthCarolinaCourage(), new DenverSummit()] as $site) {
            $this->blade('<x-site :site="$site" />', ['site' => $site])
                ->assertSee('No news feed')
                ->assertDontSee('Relay RSS')
                ->assertSee('YouTube RSS');
        }
    }

    #[Test]
    public function it_does_not_note_a_missing_feed_when_a_club_has_one()
    {
        // A club with its own RSS feed, and one with a relay feed.
        foreach ([new AngelCity(), new GothamFC()] as $site) {
            $this->blade('<x-site :site="$site" />', ['site' => $site])
                ->assertDontSee('No news feed');
        }
    }
}
