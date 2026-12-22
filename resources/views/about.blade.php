@extends("layout")

@section("header")
    <p
        class="text-4xl leading-none font-extrabold uppercase font-stretch-[62%]"
    >
        <a href="{{ route("home") }}">
            WoSo <span class="text-accent">RSS</span> Relay
        </a>
    </p>
@endsection

@section("content")
    <article class="mx-auto mt-11 max-w-[65ch] text-lg">
        <div
            class="mb-5 flex flex-wrap items-baseline justify-between gap-3 border-b-2 border-ink pb-1.5"
        >
            <h1
                class="text-2xl font-bold tracking-wide uppercase font-stretch-[70%]"
            >
                About
            </h1>
            @if (config("relay.release_date") && config("relay.release_commit"))
                <aside class="text-sm text-quiet">
                    v{{ \Carbon\Carbon::createFromTimeString(config("relay.release_date"))->format("Ymd") }} &bull; {{ config("relay.release_commit") }}
                </aside>
            @endif
        </div>
        <p class="mb-4">
            There are a surprising number of websites in the Women's Football
            space that do not offer RSS feeds. As a proponent of RSS I thought
            it would be helpful to create proxy feeds for those sites and offer
            them here.
        </p>
        <p class="mb-4">
            Want a site added? Found a broken feed?
            <a
                href="https://github.com/stagerightlabs/woso-rss-relay/issues/new/choose"
                target="_blank"
                class="text-accent underline underline-offset-4"
            >
                Open an issue on GitHub</a
            >. If you don't use GitHub, email ryan at stagerightlabs dot com.
            Sites with existing feeds are listed in the directory as well; my
            hope is that this can be an ongoing resource for WoSo RSS content.
        </p>
        <p class="mt-8 border-l-[6px] border-accent pl-4">
            <span
                class="block text-2xl leading-tight font-bold font-stretch-[70%]"
            >
                The WoSo RSS relay is a resource for fans built by a fan.
            </span>
            <span class="mt-1 block text-sm text-quiet">
                Original copyrights remain with their owners.
            </span>
        </p>
    </article>
@endsection
