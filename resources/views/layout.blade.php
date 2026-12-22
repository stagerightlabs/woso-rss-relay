<!DOCTYPE html>
<html lang="{{ str_replace("_", "-", app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="color-scheme" content="light dark" />
        <meta
            name="description"
            content="News and video feeds for women’s footy, including custom feeds for many sites that don’t have their own."
        />
        <title>WoSo RSS Relay</title>
        @vite(["resources/css/app.css", "resources/js/app.js"])
    </head>
    <body class="bg-paper font-sans text-ink">
        <div class="mx-auto max-w-[1040px] px-5">
            <header class="border-b-[6px] border-ink pt-10 pb-5">
                @yield("header")
            </header>

            <main>
                @yield("content")
            </main>

            <footer
                class="mt-14 flex flex-wrap justify-between gap-3 border-t-[6px] border-ink pt-4 pb-10 text-sm"
            >
                <nav class="flex gap-5 font-semibold">
                    <a
                        href="{{ route("about") }}"
                        class="underline underline-offset-4 hover:text-accent"
                    >
                        About
                    </a>
                    <a
                        href="https://github.com/stagerightlabs/woso-rss-relay/issues/new/choose"
                        class="underline underline-offset-4 hover:text-accent"
                    >
                        Request a feed
                    </a>
                    <a
                        href="https://github.com/stagerightlabs/woso-rss-relay/"
                        class="underline underline-offset-4 hover:text-accent"
                    >
                        GitHub
                    </a>
                </nav>
                {{-- The About page says this in its own text. --}}
                @unless (request()->routeIs("about"))
                    <p class="text-quiet">
                        Original copyrights remain with their owners.
                    </p>
                @endunless
            </footer>
        </div>

        <p class="sr-only" aria-live="polite" data-copy-status></p>

        @env("local")
            @include("break-points")
        @endenv
    </body>
</html>
