<?php

declare(strict_types=1);

namespace Relay\Sites;

use Illuminate\Support\Collection;

final class Catalog
{
    /**
     * Available sources.
     *
     * @var array<int, class-string>
     */
    protected static array $sources = [
        Nwsl::class,
        AngelCity::class,
        BayFC::class,
        ChicagoStars::class,
        NorthCarolinaCourage::class,
        RacingLouisville::class,
        SanDiegoWave::class,
        SeattleReign::class,
        WashingtonSpirit::class,
        GothamFC::class,
        OrlandoPride::class,
        KansasCityCurrent::class,
        HoustonDash::class,
        UtahRoyals::class,
        PortlandThorns::class,
        Nsl::class,
        VancouverRise::class,
        CalgaryWild::class,
        HalifaxTides::class,
        MontrealRoses::class,
        OttawaRapid::class,
        AfcToronto::class,
        UsSoccer::class,
        BostonLegacy::class,
        ColumbusFlight::class,
        DenverSummit::class,
        AtlantaCity::class,
    ];

    /**
     * Return a collection of available sites.
     *
     * @return Collection<array-key,Site>
     */
    public static function all(): Collection
    {
        return (new Collection(self::$sources))
            ->map(function ($site) {
                /** @var Site */
                return new $site();
            });
    }

    /**
     * Return a collection of available sites sorted by name.
     *
     * @return Collection<array-key,Site>
     */
    public static function sorted(): Collection
    {
        return self::all()->sort(fn($a, $b) => strnatcasecmp($a->title(), $b->title()));
    }

    /**
     * Return the sites listed on the home page, grouped by category.
     *
     * @return Collection<string,Collection<array-key,Site>>
     */
    public static function grouped(): Collection
    {
        /** @var Collection<string,Collection<array-key,Site>> */
        $grouped = self::all()->reject(fn(Site $site) => $site->hidden())->groupBy(fn($site) => $site->category()->value);

        return $grouped->sortBy(fn($sites, $category) => Category::from($category)->title())->map(
            fn($sites)
            /** @var Collection<array-key,Site> */
            => $sites->sort(fn($a, $b) => strnatcasecmp($a->title(), $b->title())),
        );
    }

    /**
     * Retrieve a site by slug if it exists.
     */
    public static function find(string $slug): ?Site
    {
        return self::all()->first(fn(Site $site) => $site::slug() === $slug);
    }

    /**
     * The slugs of every available site.
     *
     * @return Collection<array-key,string>
     */
    public static function slugs(): Collection
    {
        return self::all()->map(fn(Site $site) => $site::slug())->values();
    }
}
