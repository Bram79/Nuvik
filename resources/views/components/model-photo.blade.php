@props(['model'])

{{-- A picture of the model, only after a person approved it. The file is on our own server, with the credit the licence asks for. --}}
@php $photo = $model->photo()->where('approved', true)->first(); @endphp
@if ($photo)
    <figure {{ $attributes->class('mt-6 max-w-xl') }}>
        <img src="{{ asset('storage/'.$photo->path) }}" width="{{ $photo->width }}" height="{{ $photo->height }}"
             alt="{{ \App\Site\Seo::modelName($model) }}" class="h-auto w-full rounded-lg border border-brand-100">
        <figcaption class="mt-1 text-xs text-ink-soft">
            Foto van dit model (kan een andere generatie zijn).
            @if ($photo->author) Maker: {{ $photo->author }}. @endif
            Licentie: @if ($photo->license_url)<a href="{{ $photo->license_url }}" rel="noopener nofollow" target="_blank" class="underline underline-offset-2">{{ $photo->license }}</a>@else{{ $photo->license }}@endif,
            via <a href="{{ $photo->source_url }}" rel="noopener nofollow" target="_blank" class="underline underline-offset-2">Wikimedia Commons</a>.
        </figcaption>
    </figure>
@endif
