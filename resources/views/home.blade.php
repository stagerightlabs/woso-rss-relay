@extends("layout")

@section("header")
    <h1
        class="text-[clamp(2.6rem,9vw,5.5rem)] leading-[0.9] font-extrabold uppercase font-stretch-[62%]"
    >
        WoSo <span class="text-accent">RSS</span> Relay
    </h1>
    <p class="mt-3.5 text-balance text-quiet">
        News and video feeds for women’s footy, including custom feeds for many
        sites that don’t have their own.
    </p>
@endsection

@section("content")
    @foreach ($sites as $category => $members)
        <section class="mt-11">
            <h2
                class="flex items-baseline justify-between gap-3 border-b-2 border-ink pb-1.5 text-2xl font-bold tracking-wide uppercase font-stretch-[70%]"
            >
                {{ \Relay\Sites\Category::from($category)->title() }}
                <span class="text-accent tabular-nums" aria-hidden="true">
                    {{ $members->count() }}
                </span>
            </h2>
            <ul class="grid grid-cols-1 gap-x-10 md:grid-cols-2">
                @foreach ($members as $site)
                    <x-site :$site />
                @endforeach
            </ul>
        </section>
    @endforeach
@endsection
