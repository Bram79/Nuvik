{{-- $result comes from StatsService::topDefects() --}}
@if (! $result['enough_data'])
    <p class="rounded-lg border border-accent-400 bg-accent-300/20 p-4 text-sm text-brand-900">
        Voor deze selectie zijn te weinig voertuigen ({{ number_format($result['total'], 0, ',', '.') }}) om betrouwbare percentages te tonen.
    </p>
@else
    @php
        $max = max(1, $result['defects']->max('percentage'));
        $partsLinksLeft = (int) config('site.parts_links_per_table');
    @endphp

    <p class="mb-3 text-ink-soft">
        Gebaseerd op {{ number_format($result['total'], 0, ',', '.') }} voertuigen.
    </p>

    <div class="overflow-x-auto">
        <table role="table" class="w-full text-left text-sm max-sm:block">
            <caption class="sr-only">Meest voorkomende APK-gebreken</caption>
            <thead role="rowgroup" class="max-sm:sr-only">
                <tr role="row" class="border-b border-brand-600">
                    <th role="columnheader" scope="col" class="py-2 pr-2">#</th>
                    <th role="columnheader" scope="col" class="py-2 pr-4">Gebrek</th>
                    <th role="columnheader" scope="col" class="py-2 pr-2 sm:pr-4">Aandeel</th>
                    <th role="columnheader" scope="col" class="py-2 text-right sm:min-w-44">Gemiddeld voor andere auto's</th>
                </tr>
            </thead>
            <tbody role="rowgroup" class="max-sm:block">
                @foreach ($result['defects'] as $i => $defect)
                    @php
                        // Higher or lower than the average for other cars: shown as a label under the share and as the colour of the bar
                        $level = null;
                        if ($defect->average !== null && $defect->percentage > $defect->average * config('site.compare.ratio_high')) {
                            $level = 'high';
                        } elseif ($defect->average !== null && $defect->percentage < $defect->average * config('site.compare.ratio_low')) {
                            $level = 'low';
                        }
                    @endphp
                    <tr role="row" class="border-b border-brand-100 align-top transition hover:bg-brand-50 max-sm:grid max-sm:grid-cols-[1.75rem_minmax(0,1fr)] max-sm:py-3">
                        <td role="cell" class="py-3 pr-2 text-ink-soft max-sm:py-0 max-sm:font-semibold">{{ $i + 1 }}</td>
                        <td role="cell" class="py-3 pr-2 sm:pr-4 max-sm:py-0 max-sm:text-base max-sm:font-medium">
                            <div class="flex items-start gap-3">
                                <x-defect-icon :description="$defect->description" />
                                <div class="min-w-0">
                                    {{ \App\Site\DefectText::plain($defect->description) }}
                                    @if ($partsLinksLeft > 0 && ($brandName ?? null) && ($category = \App\Models\PartsCategory::forDefect($defect->description)))
                                        @php $partsLinksLeft--; @endphp
                                        <a href="{{ \App\Site\AffiliateLink::url('parts', 'gebrek: '.$category['name'], $brandName, $modelName ?? '', $yearLabel ?? '', $category['id']) }}"
                                           rel="sponsored nofollow noopener" target="_blank" class="mt-1 block py-1 text-sm font-medium text-brand-700 underline underline-offset-2 hover:text-brand-900">Onderdelen: {{ \Illuminate\Support\Str::lower($category['name']) }} (partnerlink)<span class="sr-only"> (opent in een nieuw tabblad)</span></a>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td role="cell" class="py-3 pr-2 sm:pr-4 max-sm:col-start-2 max-sm:py-0 max-sm:pr-0 max-sm:pt-2">
                            {{-- How many cars: the number people understand first; the percentage next to the bar keeps cars comparable --}}
                            <p class="mb-1 tabular-nums text-ink-soft"><span class="text-base font-semibold text-brand-900">{{ number_format($defect->vehicles, 0, ',', '.') }}</span> van {{ number_format($result['total'], 0, ',', '.') }} auto's</p>
                            <div class="flex items-center gap-2">
                                <div class="bar-wrap h-1.5 min-w-0 flex-1 overflow-hidden rounded-sm bg-brand-100 sm:w-40 sm:flex-none" aria-hidden="true">
                                    <div class="bar h-1.5 rounded-sm {{ ['high' => 'bg-red-700', 'low' => 'bg-green-700'][$level] ?? 'bg-brand-600' }}" style="width: {{ round($defect->percentage / $max * 100) }}%"></div>
                                </div>
                                <span class="font-semibold tabular-nums"><span class="sr-only">Aandeel: </span><span data-count="{{ $defect->percentage }}">{{ number_format($defect->percentage, 1, ',', '.') }}%</span></span>
                            </div>
                            @if ($level === 'high')
                                <span class="mt-1 block text-xs font-medium text-red-800">vaker dan gemiddeld</span>
                            @elseif ($level === 'low')
                                <span class="mt-1 block text-xs font-medium text-green-800">minder vaak</span>
                            @endif
                        </td>
                        <td role="cell" class="py-3 text-right tabular-nums text-ink-soft max-sm:col-start-2 max-sm:py-0 max-sm:pt-1 max-sm:text-left">
                            @if ($defect->average !== null)
                                {{-- The average, turned into a number of cars for a group as big as this one --}}
                                @php $expected = (int) round($defect->average / 100 * $result['total']); @endphp
                                <span class="sm:hidden">Gemiddeld voor andere auto's: </span><span class="text-brand-900 sm:whitespace-nowrap">{{ $expected < 1 ? 'minder dan 1 auto' : 'ongeveer '.number_format($expected, 0, ',', '.')." auto's" }}</span>
                                <span class="block text-xs max-sm:inline">({{ number_format($defect->average, 1, ',', '.') }}%)</span>
                            @else
                                –
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{-- Uitleg van de twee kolommen; het voorbeeldgetal is het hoogste percentage uit de tabel zelf, dus het komt uit de database --}}
    @php $first = $result['defects']->first()->percentage; @endphp
    <div class="mt-2 space-y-1 text-sm text-ink-soft">
        <p><span class="font-semibold text-brand-900">Aandeel:</span> het deel van de auto's waarbij dit gebrek bij de APK is gevonden. {{ number_format($first, 1, ',', '.') }}% betekent: bij ongeveer {{ round($first) }} op de 100 auto's. Bij "Gemiddeld voor andere auto's" staat hoeveel het er zouden zijn in een even grote groep andere auto's.</p>
    </div>

    <x-dropdown title="Koopchecklist" id="checklist">
        <p class="mt-3 text-sm text-ink-soft">Let hierop bij het bekijken van een occasion:</p>
        <ul class="mt-3 space-y-2">
            @foreach ($result['defects']->take(5) as $defect)
                <li class="flex gap-2">
                    <span class="mt-1.5 size-3.5 shrink-0 rounded-sm border border-brand-600" aria-hidden="true"></span>
                    <span>Controleer: {{ \Illuminate\Support\Str::lcfirst(\App\Site\DefectText::plain($defect->description)) }}</span>
                </li>
            @endforeach
        </ul>
    </x-dropdown>
@endif
