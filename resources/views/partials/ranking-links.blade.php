{{-- Links to the other lists. Needs $brands. Only "alle auto's" and "per merk" exist (docs/futureupdates.md). --}}
<section class="mt-10" aria-labelledby="andere-lijsten">
    <h2 id="andere-lijsten" class="text-xl font-semibold">Andere ranglijsten</h2>

    <p class="mt-3 text-sm font-semibold text-ink-soft">Per merk</p>
    <ul class="mt-2 flex flex-wrap gap-2">
        @foreach ($brands as $b)
            <li><a href="{{ route('ranking', ['merk', $b->slug]) }}" class="chip">{{ $b->name }}</a></li>
        @endforeach
    </ul>
</section>
