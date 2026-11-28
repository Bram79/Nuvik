<?php

use App\Site\RankingService;
use Database\Seeders\DemoStatsSeeder;
use Database\Seeders\StarterModelsSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(StarterModelsSeeder::class);
    $this->seed(DemoStatsSeeder::class);
    Cache::flush();
});

// docs/futureupdates.md 3.1: only "alle auto's" and "per merk" are left, fuel and build year are gone

it('only has a ranking of all cars and one per brand', function () {
    $this->get('/ranglijst/alles')->assertOk();
    $this->get('/ranglijst/merk/audi')->assertOk();

    $this->get('/ranglijst/brandstof/benzine')->assertNotFound();
    $this->get('/ranglijst/bouwjaar/'.(RankingService::lastInspectedYear() - 3))->assertNotFound();
});

it('no longer links to rankings per fuel or build year', function () {
    foreach (['/ranglijsten', '/ranglijst/alles'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect($html)->not->toContain('Per brandstof')->not->toContain('Per bouwjaar')
            ->not->toContain('/ranglijst/brandstof/')->not->toContain('/ranglijst/bouwjaar/')
            ->toContain('Per merk');
    }
});

it('leaves rankings per fuel or build year out of the sitemap', function () {
    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($sitemap)->toContain(url('/ranglijst/alles'))
        ->not->toContain('/ranglijst/brandstof/')->not->toContain('/ranglijst/bouwjaar/');
});

it('only offers the ranking service methods that are still used', function () {
    expect(method_exists(RankingService::class, 'fuels'))->toBeFalse();
    expect(method_exists(RankingService::class, 'years'))->toBeFalse();
});
