<?php

use Database\Seeders\DemoStatsSeeder;
use Database\Seeders\StarterModelsSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(StarterModelsSeeder::class);
    $this->seed(DemoStatsSeeder::class);
    Cache::flush();
});

it('shows the round logo as the N of the name, while a screen reader still hears the whole name', function () {
    $html = $this->get('/')->assertOk()->getContent();

    // the link to the home page is named "Nuvik"; the visible text after the logo is "uvik"
    expect($html)->toMatch('/<a href="[^"]*" class="[^"]*" aria-label="Nuvik">\s*(?:\{\{--.*?--\}\}\s*)?<img[^>]*alt=""[^>]*>\s*<span[^>]*aria-hidden="true">uvik<\/span>/s');
});

it('gives the filter lists their own arrow, a bit further from the edge', function () {
    $html = $this->get('/audi/a4/b8')->assertOk()->getContent();
    $css = file_get_contents(resource_path('css/app.css'));

    expect(substr_count($html, 'class="select '))->toBe(2);
    expect($css)->toContain('.select')->toContain('appearance: none')->toContain('right 1.25rem center');
});
