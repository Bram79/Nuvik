<?php

use App\Site\DefectIcon;

/** The table with made-up numbers: 702 of 3.176 cars have the defect, other cars 20,4% on average. */
function renderCountTable(): string
{
    $row = fn (string $description, int $vehicles, float $percentage, ?float $average) => (object) compact('description', 'vehicles', 'percentage', 'average');

    return view('partials.defect-table', ['result' => [
        'enough_data' => true,
        'total' => 3176,
        'defects' => collect([
            $row('Band onvoldoende profiel', 702, 22.1, 20.4),
            $row('Iets zonder tekening', 10, 0.3, null),
        ]),
    ]])->render();
}

it('shows how many cars have a defect, with the percentage next to it', function () {
    $html = renderCountTable();

    expect($html)->toMatch('/702<\/span>\s*van 3\.176 auto/');
    expect($html)->toContain('22,1%');
});

it('turns the average of other cars into a number for a group of the same size', function () {
    // 20,4% of 3.176 is 647,9
    expect(renderCountTable())->toMatch('/ongeveer 648 auto/');
});

it('draws the part next to a defect it recognises, and nothing for the rest', function () {
    $html = renderCountTable();

    expect($html)->toContain('data-defect-icon="banden"');
    expect(substr_count($html, 'data-defect-icon='))->toBe(1);
});

it('picks the right drawing from the description of the RDW', function (string $description, ?string $icon) {
    expect(DefectIcon::for($description))->toBe($icon);
})->with([
    ['Band onvoldoende profiel', 'banden'],
    ['Bandenspanning niet op juiste waarde', 'banden'],
    ['Dimlicht onjuist afgesteld', 'verlichting'],
    ['Remlicht werkt niet', 'verlichting'],
    ['Mechanische delen van het remsysteem vertonen slijtage', 'remmen'],
    ['Stofhoes aandrijfas beschadigd en dicht niet af', 'stofhoes'],
    ['Stuur- of fuseekogel met slijtage kleiner of gelijk 1,0 mm', 'onderstel'],
    ['Schijf-, trommelrem loopt niet vrij', 'remmen'],
    ['Uitlaatsysteem lek', 'uitlaat'],
    ['Overmatige vloeistoflekkage overige vloeistoffen', 'vloeistof'],
    ['Ruitenwisserinstallatie geeft onvoldoende zicht', 'zicht'],
    ['Verplicht onderdeel ontbreekt', null],
    ['Beschermkap ontbreekt', null],
]);

it('has its own drawing for every group it can pick', function () {
    $drawings = file_get_contents(resource_path('views/components/defect-icon.blade.php'));

    foreach (array_keys(DefectIcon::GROUPS) as $group) {
        expect($drawings)->toContain("@case('{$group}')");
    }
});

it('keeps the number of the average on one line on a wide screen', function () {
    expect(renderCountTable())->toMatch('/<span class="text-brand-900 sm:whitespace-nowrap">ongeveer 648 auto/');
});
