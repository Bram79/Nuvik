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

// docs/futureupdates.md 3.2: the score as a percentage on the left, a line at 100% on every row, hatched above 100%

it('shows the score as a percentage of the average, without jargon', function () {
    $html = $this->get('/ranglijst/alles')->assertOk()->getContent();

    expect($html)->toContain('Gebreken t.o.v. gemiddeld');
    expect($html)->not->toContain('100 = gemiddeld')->not->toContain('% beter')->not->toContain('% slechter');

    // every percentage in the page is the rounded index of the service, with a % sign
    $first = app(RankingService::class)->scores()[0];
    expect($html)->toContain('data-count="'.$first['index'].'">'.number_format($first['index'], 0, ',', '.').'%</span>');
});

it('puts a line with "100%" on every row', function () {
    $html = $this->get('/ranglijst/alles')->assertOk()->getContent();

    $rows = substr_count($html, 'class="score-bar');
    expect($rows)->toBeGreaterThan(0);
    expect(substr_count($html, 'class="score-tick'))->toBe($rows);
    expect(substr_count($html, 'aria-hidden="true">100%</span>'))->toBe($rows);   // the label at the line, not a score that happens to be 100
});

it('only hatches the part above 100%', function () {
    $rows = app(RankingService::class)->scores();
    $above = count(array_filter(array_slice($rows, 0, 20), fn ($r) => $r['index'] > 100))
        + count(array_filter(array_slice($rows, -10), fn ($r) => $r['index'] > 100));

    $html = $this->get('/ranglijst/alles')->assertOk()->getContent();

    // the worst list is only shown when there are more rows than in the best list (as before)
    $shownAbove = count($rows) > 20 ? $above : count(array_filter(array_slice($rows, 0, 20), fn ($r) => $r['index'] > 100));
    expect(substr_count($html, 'class="score-over'))->toBe($shownAbove);
});

it('explains the line at 100% in plain words', function () {
    $this->get('/ranglijst/alles')->assertOk()->assertSee('streepje (100%)', false);
});
