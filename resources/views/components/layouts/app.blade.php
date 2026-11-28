<!DOCTYPE html>
<html lang="nl">
<head>
    @php
        // titles and descriptions that fit in the search results (see App\Site\Seo)
        $title = \App\Site\Seo::title((string) $title);
        $description = \App\Site\Seo::description((string) $description);
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    @if (config('site.google_verification'))
        <meta name="google-site-verification" content="{{ config('site.google_verification') }}">
    @endif
    @if (! empty($robots))
        <meta name="robots" content="{{ $robots }}">
    @endif
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="nl_NL">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    @if (config('site.ads.enabled') && config('site.ads.script_url'))
        {{-- only the address: the script itself is loaded by app.js after consent --}}
        <meta name="ads-script" content="{{ config('site.ads.script_url') }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <noscript><style>.reveal, .bar { opacity: 1; transform: none; }</style></noscript>
    {{ $head ?? '' }}
</head>
<body class="bg-white text-brand-900 antialiased">
    <a href="#inhoud" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:font-semibold focus:text-brand-700">Ga naar de inhoud</a>

    <header class="border-b border-brand-100 bg-white/85 backdrop-blur sm:sticky sm:top-0 sm:z-20">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-x-4 px-4 py-1">
            @if ($logo = \App\Site\Brand::logoUrl())
                {{-- The round logo is the N of the name: "uvik" follows it. A screen reader hears the whole name from aria-label. --}}
                <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-2 text-xl font-semibold tracking-tight text-brand-900" aria-label="{{ config('site.name') }}">
                    <img src="{{ $logo }}" alt="" width="32" height="32" class="size-8 shrink-0">
                    <span class="-ml-1.5" aria-hidden="true">{{ mb_substr(config('site.name'), 1) }}</span>
                </a>
            @else
                <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-2 text-lg font-semibold tracking-tight text-brand-900">
                    <span class="inline-block size-2.5 rounded-full bg-accent-400" aria-hidden="true"></span>
                    {{ config('site.name') }}
                </a>
            @endif
            <nav aria-label="Hoofdmenu" class="-mx-3 flex flex-wrap text-sm font-medium sm:mx-0">
                <a href="{{ route('rankings') }}" class="nav-link">Ranglijsten</a>
                <a href="{{ route('apk') }}" class="nav-link">APK-herinnering</a>
            </nav>
        </div>
    </header>

    {{ $hero ?? '' }}

    <main id="inhoud" tabindex="-1" class="mx-auto max-w-5xl px-4 py-10 focus:outline-none sm:py-14">
        {{ $slot }}
    </main>

    <x-consent-banner />

    <x-site-footer />
</body>
</html>
