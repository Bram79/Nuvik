<?php

use Database\Seeders\DemoStatsSeeder;
use Database\Seeders\StarterModelsSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(StarterModelsSeeder::class);
    $this->seed(DemoStatsSeeder::class);
    Cache::flush();
    RateLimiter::clear('plate:127.0.0.1');
    config(['site.affiliates.vehicle_report.url' => 'https://partner.example/rapport?auto={merk}+{model}&jaar={jaar}']);
});

/** The RDW knows the car, but we have no numbers for this model. */
function rdwHasLanciaDelta(): void
{
    Http::fake(['opendata.rdw.nl/*' => Http::response([[
        'kenteken' => 'AB123C', 'voertuigsoort' => 'Personenauto', 'merk' => 'LANCIA', 'handelsbenaming' => 'DELTA',
        'datum_eerste_toelating_dt' => '2012-05-04T00:00:00.000', 'vervaldatum_apk_dt' => '2027-06-13T00:00:00.000',
    ]])]);
}

it('sends a car we have no numbers for to its own page, without the plate in the address', function () {
    rdwHasLanciaDelta();

    $this->post('/kenteken', ['kenteken' => 'AB-123-C'])->assertRedirect(route('plate.no_stats'));
    expect(route('plate.no_stats'))->not->toContain('AB')->not->toContain('123');
});

it('shows the car, the message and the vehicle report on that page', function () {
    rdwHasLanciaDelta();

    $html = $this->followingRedirects()->post('/kenteken', ['kenteken' => 'AB-123-C'])->assertOk()->getContent();

    expect($html)->toContain('Van deze auto hebben we nog geen cijfers');
    expect($html)->toContain('Lancia Delta uit 2012');
    expect($html)->toContain('plek=kenteken-onbekend');
    expect($html)->toContain('noindex');
    expect(strtoupper(json_encode(session()->all())))->not->toContain('AB123C');   // the plate is not kept
});

it('no longer shows the car on the home page', function () {
    rdwHasLanciaDelta();
    $this->post('/kenteken', ['kenteken' => 'AB-123-C']);

    $this->get('/')->assertOk()->assertDontSee('plek=kenteken-onbekend', false)->assertDontSee('Lancia Delta');
});

it('goes back to the home page when the page is opened without a plate search', function () {
    $this->get('/kenteken/geen-cijfers')->assertRedirect(route('home'));
});

it('keeps an unknown plate as a short message on the home page', function () {
    Http::fake(['opendata.rdw.nl/*' => Http::response([])]);

    $this->post('/kenteken', ['kenteken' => 'AB-123-C'])->assertRedirect(route('home'))
        ->assertSessionHas('plate_error', 'We vonden geen auto met dit kenteken.');
});
