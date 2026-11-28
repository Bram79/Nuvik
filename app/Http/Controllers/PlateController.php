<?php

namespace App\Http\Controllers;

use App\Site\PlateLookup;
use App\Site\PlateVisit;
use App\Site\RateGate;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class PlateController extends Controller
{
    private const MESSAGES = [
        'invalid' => 'Dit is geen geldig kenteken. Een kenteken heeft 6 tekens, bijvoorbeeld AB-123-C.',
        'not_found' => 'We vonden geen auto met dit kenteken.',
        'not_supported' => 'We tonen alleen cijfers voor personenauto\'s. Dit kenteken hoort bij een ander voertuig.',
        'unavailable' => 'De RDW is nu niet bereikbaar. Probeer het straks nog eens.',
        'unknown_model' => 'We hebben deze auto gevonden, maar we hebben (nog) geen cijfers voor dit model.',
    ];

    /** A plate goes in with POST so that it does not end up in the URL or in server logs. */
    public function lookup(Request $request, PlateLookup $lookup)
    {
        if (! RateGate::attempt('plate:'.$request->ip(), (int) config('site.limits.plate_per_minute'))) {
            return redirect()->route('home')->with('plate_error', 'Je zoekt te snel. Probeer het over een minuut opnieuw.');
        }

        $result = $lookup->find(is_string($request->input('kenteken')) ? $request->input('kenteken') : '');

        // "no_stats": no numbers for that year, so the visitor lands on the model page instead
        if (in_array($result['status'], ['found', 'no_stats'], true)) {
            PlateVisit::mark($result['model_id'] ?? null, $result['year'] ?? null, $result['price'] ?? null);

            return redirect($result['url']);
        }

        // a car we have no numbers for gets its own page with the vehicle report (make, model, year and price only, never the plate)
        if ($result['status'] === 'unknown_model' && $result['brand'] !== '' && $result['model'] !== '') {
            return redirect()->route('plate.no_stats')
                ->with('plate_error', self::MESSAGES['unknown_model'])
                ->with('plate_unknown_car', Arr::only($result, ['brand', 'model', 'year', 'price']));
        }

        return redirect()->route('home')->with('plate_error', self::MESSAGES[$result['status']]);
    }

    /** The page after a plate search for a car we have no numbers for. The data lives in the session for this one visit. */
    public function noStats()
    {
        $car = session('plate_unknown_car');

        if (! is_array($car)) {
            return redirect()->route('home');
        }

        return view('pages.plate-no-stats', ['car' => $car]);
    }
}
