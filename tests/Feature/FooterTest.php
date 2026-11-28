<?php

use App\Site\StatsService;
use Database\Seeders\DemoStatsSeeder;
use Database\Seeders\StarterModelsSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(StarterModelsSeeder::class);
    $this->seed(DemoStatsSeeder::class);
    Cache::flush();
});

/** Only the footer of a page. */
function footerOf(string $html): string
{
    return substr($html, strpos($html, '<footer'));
}

// docs/futureupdates.md 3.3: a fuller footer with popular models, a link to the APK reminder, contact and socials

it('links to the APK reminder, the rankings and the most popular models', function () {
    $footer = footerOf($this->get('/')->assertOk()->getContent());

    expect($footer)->toContain('href="'.route('apk').'"')->toContain('Herinner mij');
    expect($footer)->toContain('href="'.route('rankings').'"');
    expect($footer)->toContain('Populaire modellen');

    // the first popular model of the site is in the footer, with a link to its page
    $first = app(StatsService::class)->popularModels(5)->first();
    expect($footer)->toContain(route('model', [$first->brand->slug, $first->slug]));
});

it('asks for no plate or e-mail address on every page: the footer has no form', function () {
    $footer = footerOf($this->get('/')->assertOk()->getContent());

    expect($footer)->not->toContain('<form')->not->toContain('<input');
});

it('shows contact and socials only when they are filled in', function () {
    $footer = footerOf($this->get('/')->getContent());
    expect($footer)->not->toContain('mailto:')->not->toContain('instagram.com');

    config(['site.contact_email' => 'info@voorbeeld.nl', 'site.socials.instagram' => 'https://www.instagram.com/voorbeeld']);
    $footer = footerOf($this->get('/')->getContent());

    expect($footer)->toContain('href="mailto:info@voorbeeld.nl"');
    expect($footer)->toMatch('/<a href="https:\/\/www\.instagram\.com\/voorbeeld"[^>]*target="_blank"[^>]*rel="noopener"/');
    expect($footer)->not->toContain('tiktok.com')->not->toContain('facebook.com');   // not filled in, so not shown
});

it('keeps the warnings and the year at the bottom', function () {
    $footer = footerOf($this->get('/')->getContent());

    expect($footer)->toContain('niet gelieerd aan de overheid of de RDW')->toContain('Laat een auto altijd zelf keuren');
    expect($footer)->toContain('© '.now()->year);
});

it('does not break an error page when the models cannot be loaded', function () {
    $this->get('/ranglijst/merk/bestaatniet')->assertNotFound()->assertSee('<footer', false);

    // even without the tables the page and the footer still render
    DB::statement('DROP TABLE vehicle_counts');
    Cache::flush();
    $this->get('/privacy')->assertOk()->assertSee('<footer', false)->assertDontSee('Populaire modellen');
});

it('does not run a query for the footer once the list is in the cache', function () {
    $this->get('/privacy');   // fills the cache

    DB::enableQueryLog();
    $this->get('/privacy');
    $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'car_models') || str_contains($q, 'vehicle_counts'));

    expect($queries)->toBeEmpty();
});
