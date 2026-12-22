<?php

declare(strict_types=1);

namespace Tests\Concerns;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use Relay\Sites\Catalog;
use ReflectionProperty;
use Tests\Doubles\QuietSite;

/**
 * Every real club has a news source, so tests of a club without one add a
 * double to the catalog.
 */
trait AddsQuietSite
{
    /** @var array<int, class-string> */
    private array $realSources = [];

    #[Before]
    public function addQuietSite(): void
    {
        $sources = new ReflectionProperty(Catalog::class, 'sources');
        $this->realSources = $sources->getValue();
        $sources->setValue(null, [...$this->realSources, QuietSite::class]);
    }

    #[After]
    public function removeQuietSite(): void
    {
        (new ReflectionProperty(Catalog::class, 'sources'))->setValue(null, $this->realSources);
    }
}
