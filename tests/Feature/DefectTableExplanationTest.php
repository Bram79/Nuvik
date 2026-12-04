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

it('keeps the column name Aandeel and names the average column in plain words', function () {
    $html = $this->get('/audi/a4/b8')->assertOk()->getContent();

    expect($html)->toContain('>Aandeel</th>')->toContain('Gemiddeld voor andere auto');
    // the asterisk of the old column name is gone
    expect($html)->not->toContain('Gemiddeld*');
});

it('explains the columns under the table, with an example number taken from the table itself', function () {
    $html = $this->get('/audi/a4/b8')->assertOk()->getContent();

    expect($html)->toContain('Aandeel:')->toContain('Gemiddeld voor andere auto');
    expect($html)->toMatch('/betekent: bij ongeveer \d+ op de 100 auto/');
});

/**
 * Renders the table with made-up numbers, so there is surely one defect above and one below the average.
 * 20 is far above 5 (ratio 4), 1 is far below 5 (ratio 0.2), 5 is just the average.
 */
function renderDefectTable(): string
{
    $row = fn (string $description, float $percentage, ?float $average) => (object) ['description' => $description, 'percentage' => $percentage, 'average' => $average, 'vehicles' => (int) ($percentage * 10)];

    return view('partials.defect-table', ['result' => [
        'enough_data' => true,
        'total' => 1000,
        'defects' => collect([
            $row('Remschijf versleten', 20.0, 5.0),
            $row('Band onvoldoende profiel', 5.0, 5.0),
            $row('Ruitenwisser versleten', 1.0, 5.0),
        ]),
    ]])->render();
}

it('puts the label "vaker dan gemiddeld" or "minder vaak" under the share, not under the average', function () {
    $html = renderDefectTable();

    // the label comes right after the percentage of the share, before the cell of the average starts
    expect($html)->toMatch('/20,0%<\/span><\/span>\s*<\/div>\s*<span[^>]*>vaker dan gemiddeld<\/span>/');
    expect($html)->toMatch('/1,0%<\/span><\/span>\s*<\/div>\s*<span[^>]*>minder vaak<\/span>/');
});

it('colours the bar red above the average, green below it and blue around it', function () {
    $html = renderDefectTable();

    preg_match_all('/<div class="bar [^"]*"/', $html, $bars);

    expect($bars[0])->toHaveCount(3);
    expect($bars[0][0])->toContain('bg-red-700');
    expect($bars[0][1])->toContain('bg-brand-600');
    expect($bars[0][2])->toContain('bg-green-700');
});
