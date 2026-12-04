@props(['description'])

{{-- Our own simple drawing of the part. Decorative: the name of the defect next to it says what it is. --}}
@php $icon = \App\Site\DefectIcon::for($description); @endphp
@if ($icon)
    <span {{ $attributes->class('flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-900') }} data-defect-icon="{{ $icon }}" aria-hidden="true">
        <svg viewBox="0 0 32 32" class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            @switch($icon)
                @case('banden')
                    {{-- a tyre with its rim --}}
                    <circle cx="16" cy="16" r="12" /><circle cx="16" cy="16" r="6" /><path d="M16 4v6M16 22v6M4 16h6M22 16h6" />
                    @break
                @case('verlichting')
                    {{-- a headlight with beams --}}
                    <path d="M17 7c-5 0-9 4-9 9s4 9 9 9c1.5 0 2-1 2-2V9c0-1-.5-2-2-2Z" /><path d="M23 10h5M23 16h5M23 22h5" />
                    @break
                @case('remmen')
                    {{-- a brake disc with its caliper --}}
                    <circle cx="14" cy="17" r="11" /><circle cx="14" cy="17" r="3.5" /><path d="M18 4.5c5 1.5 9 6 9.5 11.5l-5 .5c-.4-3.3-2.7-6-5.8-7Z" />
                    @break
                @case('stofhoes')
                    {{-- a drive shaft with its folded rubber boot --}}
                    <path d="M2 16h7M23 16h7" /><path d="M9 9v14M13 11v10M17 12.5v7M21 14v4" /><path d="M9 9l4 2 4 1.5 4 1.5M9 23l4-2 4-1.5 4-1.5" />
                    @break
                @case('onderstel')
                    {{-- a spring with its damper --}}
                    <path d="M16 3v4M16 25v4" /><path d="M9 7h14L9 11.5h14L9 16h14L9 20.5h14L9 25h14" />
                    @break
                @case('uitlaat')
                    {{-- a muffler with the pipe and exhaust --}}
                    <path d="M2 18h6M22 18h4" /><rect x="8" y="13" width="14" height="10" rx="5" /><path d="M27 14c3-1 0-4 3-5M27 22c3 1 0 4 3 5" />
                    @break
                @case('vloeistof')
                    {{-- a drop above a puddle --}}
                    <path d="M16 4c4 6 7 9.5 7 13a7 7 0 0 1-14 0c0-3.5 3-7 7-13Z" /><path d="M6 28h20" />
                    @break
                @case('zicht')
                    {{-- a windscreen with a wiper --}}
                    <path d="M4 24 7 9c6-2 12-2 18 0l3 15Z" /><path d="M16 24l-7-9" />
                    @break
            @endswitch
        </svg>
    </span>
@endif
