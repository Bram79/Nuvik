<?php

namespace App\Console\Commands;

use App\Models\CarModel;
use App\Models\ModelPhoto;
use App\Wikidata\CommonsClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

class PhotosFetch extends Command
{
    protected $signature = 'photos:fetch
        {--limit=20 : How many models to try, the ones with the most cars first}
        {--model= : Only this model (id)}';

    protected $description = 'Fetch free pictures of car models from Wikimedia Commons (approve them in the admin)';

    public function handle(CommonsClient $commons): int
    {
        $query = CarModel::with('brand')->whereNotNull('wikidata_id')
            ->whereNotIn('id', ModelPhoto::select('car_model_id'));

        if ($this->option('model')) {
            $query->whereKey($this->option('model'));
        }

        $cars = DB::table('vehicle_counts')->groupBy('car_model_id')->selectRaw('car_model_id, sum(total_vehicles) as cars')->pluck('cars', 'car_model_id');
        $models = $query->get()->sortByDesc(fn ($m) => $cars[$m->id] ?? 0)->take((int) $this->option('limit'));
        $saved = 0;

        foreach ($models as $model) {
            $name = "{$model->brand->name} {$model->name}";
            $photo = $commons->photoFor($model->wikidata_id);
            $bytes = $photo ? $commons->download($photo['url']) : null;

            if ($bytes === null) {
                $this->line("{$name}: no free picture");
            } else {
                $path = "cars/{$model->id}.{$photo['extension']}";
                Storage::disk('public')->put($path, $bytes);
                ModelPhoto::create(['car_model_id' => $model->id, 'path' => $path] + collect($photo)->except(['url', 'extension'])->all());
                $this->info("{$name}: {$photo['license']} ({$photo['author']})");
                $saved++;
            }

            Sleep::for(500)->milliseconds();   // be friendly to Wikimedia
        }

        $this->info("{$saved} pictures saved. Approve them in the admin under 'Autofoto's' before visitors see them.");

        return self::SUCCESS;
    }
}
