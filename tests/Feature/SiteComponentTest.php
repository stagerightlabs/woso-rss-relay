<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Relay\Sites\AngelCity;
use Relay\Sites\GothamFC;
use Relay\Sites\UsSoccer;
use Tests\Doubles\QuietSite;
use Tests\TestCase;

class SiteComponentTest extends TestCase
{
    #[Test]
    public function it_notes_when_a_club_has_no_news_feed()
    {
        $this->blade('<x-site :site="$site" />', ['site' => new QuietSite()])
            ->assertSee('No news feed')
            ->assertDontSee('Relay RSS')
            ->assertSee('YouTube RSS');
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

    #[Test]
    public function it_renders_a_plain_image_for_a_logo_without_a_dark_variant()
    {
        $this->blade('<x-site :site="$site" />', ['site' => new UsSoccer()])
            ->assertSee('us-soccer-logo.png')
            ->assertSee('dark:bg-white', false)
            ->assertDontSee('<source', false);
    }

    #[Test]
    public function it_offers_a_dark_logo_when_the_file_exists()
    {
        $public = sys_get_temp_dir() . '/relay-dark-logo-' . getmypid();
        @mkdir("{$public}/images", 0777, true);
        touch("{$public}/images/us-soccer-logo-dark.png");
        $this->app->usePublicPath($public);

        try {
            $this->blade('<x-site :site="$site" />', ['site' => new UsSoccer()])
                ->assertSee('media="(prefers-color-scheme: dark)"', false)
                ->assertSee('us-soccer-logo-dark.png')
                ->assertDontSee('dark:bg-white', false);
        } finally {
            unlink("{$public}/images/us-soccer-logo-dark.png");
            rmdir("{$public}/images");
            rmdir($public);
        }
    }
}
