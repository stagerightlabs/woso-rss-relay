@props([
    "site",
])

@php
    $logo = $site->logo();
    $file = basename($logo);
    // A logo drawn for dark backgrounds sits beside the usual one as "{name}-dark.{ext}".
    $darkFile = preg_replace('/(\.\w+)$/', '-dark$1', $file);
    $darkLogo = $file !== '' && file_exists(public_path("images/{$darkFile}")) ? asset("images/{$darkFile}") : null;
    // These have an opaque white background, which needs some padding to look deliberate in dark mode.
    $opaque = ! $darkLogo && in_array($file, ['us-soccer-logo.png']);

    $feeds = array_filter([
        'RSS' => $site->rss(),
        'Relay RSS' => $site->relay(),
        'YouTube RSS' => $site->youtube(),
    ]);
@endphp

<li
    {{ $attributes->merge(["class" => "border-hair grid grid-cols-[56px_1fr] gap-4 border-b py-4"]) }}
>
    <div class="grid h-14 w-14 place-items-center">
        @if ($logo)
            <picture>
                @if ($darkLogo)
                    <source
                        srcset="{{ $darkLogo }}"
                        media="(prefers-color-scheme: dark)"
                    />
                @endif

                <img
                    src="{{ $logo }}"
                    alt=""
                    @class(["max-h-13 max-w-13", "dark:rounded dark:bg-white dark:p-[3px]" => $opaque])
                />
            </picture>
        @endif
    </div>

    <div>
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
            <h3 class="text-lg font-semibold">{{ $site->title() }}</h3>
            @if ($site->url())
                <a
                    href="{{ $site->url() }}"
                    target="_blank"
                    rel="noopener"
                    class="text-[0.8rem] text-quiet hover:text-accent"
                    aria-label="Website of {{ $site->title() }}"
                >
                    Website
                    <span aria-hidden="true">↗</span>
                </a>
            @endif
        </div>

        <ul class="mt-2 flex flex-wrap gap-2 text-[0.85rem]">
            @if (! $site->rss() && ! $site->relay())
                <li
                    class="self-center text-quiet"
                    title="This club doesn't currently publish a news feed that we can read"
                >
                    No news feed
                </li>
            @endif

            @foreach ($feeds as $label => $url)
                <li class="flex border border-hair">
                    <a
                        href="{{ $url }}"
                        target="_blank"
                        rel="noopener"
                        class="px-2.5 py-1 font-medium hover:text-accent"
                        aria-label="{{ $label }} for {{ $site->title() }}"
                    >
                        {{ $label }}
                    </a>
                    <button
                        type="button"
                        class="flex min-w-8 cursor-pointer items-center justify-center border-l border-hair text-quiet hover:bg-accent hover:text-paper"
                        data-copy="{{ $url }}"
                        aria-label="Copy {{ $label }} URL for {{ $site->title() }}"
                        hidden
                    >
                        <svg
                            data-icon-copy
                            class="h-3.5 w-3.5 fill-none stroke-current stroke-[1.4]"
                            viewBox="0 0 16 16"
                            aria-hidden="true"
                        >
                            <path d="M5.5 5.5h8v8h-8zM10.5 5.5v-3h-8v8h3" />
                        </svg>
                        <svg
                            data-icon-copied
                            class="hidden h-3.5 w-3.5 fill-none stroke-current stroke-[1.4]"
                            viewBox="0 0 16 16"
                            aria-hidden="true"
                        >
                            <path d="M3 8.5l3.5 3.5L13 4.5" />
                        </svg>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</li>
