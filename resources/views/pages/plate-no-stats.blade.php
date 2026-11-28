@php
    // $car comes from the session: make, model, year and price of the car that was just looked up. Never the plate.
    $name = trim($car['brand'].' '.$car['model']).($car['year'] ? ' uit '.$car['year'] : '');
@endphp
<x-layouts.app
    title="Van deze auto hebben we nog geen cijfers"
    description="Na een kentekenzoekopdracht: voor dit model hebben we nog geen APK-cijfers."
    robots="noindex,follow">

    <x-breadcrumbs :items="[['Home', route('home')], ['Kenteken', route('plate.no_stats')]]" />

    <h1 class="text-3xl sm:text-4xl">Van deze auto hebben we nog geen cijfers</h1>
    <p class="mt-3 max-w-2xl text-ink-soft">We hebben je auto gevonden: een {{ $name }}. We hebben (nog) geen cijfers voor dit model.</p>

    <x-plate-price :price="$car['price'] ?? null" />
    <x-plate-cta :brand="$car['brand']" :model="$car['model']" :year="$car['year'] ?? ''" position="kenteken-onbekend" />

    <section class="mt-8 panel" aria-labelledby="ander-model">
        <h2 id="ander-model" class="text-lg font-semibold">Zoek een ander model</h2>
        <p class="mt-1 text-sm text-ink-soft">Bekijk de cijfers van een vergelijkbare auto, of zoek op merk of model.</p>
        <p class="mt-4"><a href="{{ route('home') }}" class="btn">Naar de homepage</a></p>
    </section>
</x-layouts.app>
