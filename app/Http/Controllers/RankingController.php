<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Site\RankingService;

class RankingController extends Controller
{
    public function __construct(private RankingService $rankings) {}

    /** /ranglijsten: all the lists. */
    public function index()
    {
        return view('pages.rankings', [
            'brands' => Brand::withStats()->orderBy('name')->get(),
        ]);
    }

    /** /ranglijst/alles and /ranglijst/merk/audi. Rankings per fuel or build year no longer exist (docs/futureupdates.md). */
    public function show(string $scope, ?string $value = null)
    {
        $brand = null;

        match ($scope) {
            'alles' => abort_unless($value === null, 404),
            'merk' => $brand = Brand::where('slug', $value)->firstOrFail(),
            default => abort(404),
        };

        $rows = $this->rankings->scores($brand?->id);

        return view('pages.ranking', [
            'rows' => $rows,
            'best' => array_slice($rows, 0, 20),
            'worst' => array_reverse(array_slice($rows, -10)),
            'scope' => $scope,
            'brand' => $brand,
            'label' => $brand?->name ?? '',
            'brands' => Brand::withStats()->orderBy('name')->get(),
            'url' => url()->current(),
        ]);
    }
}
