@php
    // The popular models come from the cache (plain arrays). When they cannot be loaded, for example on an error page
    // without a database, the column is left out and the page still works.
    try {
        $popular = app(\App\Site\StatsService::class)->footerModels(5);
    } catch (\Throwable) {
        $popular = [];
    }
    $socials = array_filter((array) config('site.socials'));
    $link = 'inline-flex min-h-8 items-center text-brand-100 underline-offset-2 hover:text-white hover:underline';
    $heading = 'text-xs font-semibold uppercase tracking-wide text-white';
@endphp
<footer class="mt-16 border-t border-white/10 bg-brand-900 text-sm text-brand-100">
    <div class="mx-auto max-w-5xl px-4 pt-12 pb-8">
        <div class="grid gap-10 md:grid-cols-3">
            {{-- Name, one sentence and the APK reminder: a plain link, no form, so no plate or e-mail field on every page --}}
            <div>
                <p class="text-lg font-semibold text-white">{{ config('site.name') }}</p>
                <p class="mt-2 max-w-xs">APK-gebreken per automodel, uit open data van de RDW.</p>
                <div class="mt-5 max-w-xs rounded-lg border border-white/20 bg-white/5 p-4">
                    <p class="font-semibold text-white">Nooit meer je APK vergeten</p>
                    <a href="{{ route('apk') }}" class="btn mt-3">Herinner mij</a>
                </div>
            </div>

            <div>
                <nav aria-label="Voetmenu">
                    <h2 class="{{ $heading }}">Ontdek</h2>
                    <ul class="mt-3 space-y-1">
                        <li><a href="{{ route('rankings') }}" class="{{ $link }}">Ranglijsten</a></li>
                        <li><a href="{{ route('apk') }}" class="{{ $link }}">APK-herinnering</a></li>
                    </ul>
                </nav>
                @if ($popular)
                    <h2 class="mt-6 {{ $heading }}">Populaire modellen</h2>
                    <ul class="mt-3 space-y-1">
                        @foreach ($popular as $model)
                            <li><a href="{{ route('model', [$model['brand'], $model['model']]) }}" class="{{ $link }}">{{ $model['name'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <h2 class="{{ $heading }}">Over {{ config('site.name') }}</h2>
                <ul class="mt-3 space-y-1">
                    <li><a href="{{ route('privacy') }}" class="{{ $link }}">Privacy</a></li>
                    @if (config('site.ads.enabled') || config('site.consent_banner'))
                        <li><button type="button" data-consent-open class="{{ $link }}">Cookie-instellingen</button></li>
                    @endif
                </ul>

                @if (filled(config('site.contact_email')))
                    <h2 class="mt-6 {{ $heading }}">Contact</h2>
                    <p class="mt-3"><a href="mailto:{{ config('site.contact_email') }}" class="{{ $link }}">{{ config('site.contact_email') }}</a></p>
                @endif

                @if ($socials)
                    {{-- Plain links that open in a new tab: no scripts or embeds of the social networks, so no cookies --}}
                    <ul class="mt-6 flex gap-3" aria-label="Social media">
                        @foreach ($socials as $network => $url)
                            <li>
                                <a href="{{ $url }}" target="_blank" rel="noopener" class="flex size-11 items-center justify-center rounded-full border border-white/40 text-white transition hover:bg-white hover:text-brand-900">
                                    <span class="sr-only">{{ ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook'][$network] ?? ucfirst($network) }} (opent in een nieuw tabblad)</span>
                                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        @switch($network)
                                            @case('instagram')
                                                <rect x="3.5" y="3.5" width="17" height="17" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17" cy="7" r="0.8" />
                                                @break
                                            @case('tiktok')
                                                <path d="M14 4v10.5a3.5 3.5 0 1 1-3.5-3.5M14 4c.4 2.4 2 3.8 4.5 4" />
                                                @break
                                            @default
                                                <path d="M14 21v-8h2.6l.4-3H14V8.2c0-.9.3-1.5 1.6-1.5H17V4.1c-.3 0-1.2-.1-2.3-.1-2.3 0-3.7 1.4-3.7 3.9V10H8.5v3H11v8" />
                                        @endswitch
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- The two warnings that were already there, with the year --}}
        <div class="mt-10 space-y-1 border-t border-white/15 pt-6 text-xs">
            <p>© {{ now()->year }} {{ config('site.name') }} · Bron: RDW open data (CC-0). {{ config('site.name') }} is een onafhankelijke website en is niet gelieerd aan de overheid of de RDW.</p>
            <p>De cijfers zijn een indicatie: ze zijn gebaseerd op geregistreerde voertuigen en geconstateerde APK-gebreken en zeggen niets over een individuele auto. Laat een auto altijd zelf keuren voordat je koopt.</p>
        </div>
    </div>
</footer>
