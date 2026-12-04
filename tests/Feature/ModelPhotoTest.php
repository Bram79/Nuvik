<?php

use App\Models\CarModel;
use App\Models\ModelPhoto;
use App\Models\User;
use Database\Seeders\DemoStatsSeeder;
use Database\Seeders\StarterModelsSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(StarterModelsSeeder::class);
    $this->seed(DemoStatsSeeder::class);
    Cache::flush();
    Storage::fake('public');
    $this->a4 = CarModel::whereHas('brand', fn ($q) => $q->where('slug', 'audi'))->where('slug', 'a4')->firstOrFail();
    $this->a4->update(['wikidata_id' => 'Q101']);
});

/** Wikidata says the A4 has a picture; Commons tells who made it and under which licence. */
function fakeCommons(string $license = 'CC BY-SA 4.0', string $artist = '<a href="//example.org">Jan Jansen</a>', string $thumb = 'https://upload.wikimedia.org/thumb/Audi_A4.jpg/960px-Audi_A4.jpg'): void
{
    Http::fake([
        'www.wikidata.org/*' => Http::response(['claims' => ['P18' => [['mainsnak' => ['datavalue' => ['value' => 'Audi A4.jpg']]]]]]),
        'commons.wikimedia.org/*' => Http::response(['query' => ['pages' => [['imageinfo' => [[
            'thumburl' => $thumb, 'thumbwidth' => 960, 'thumbheight' => 540,
            'mime' => 'image/jpeg', 'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Audi_A4.jpg',
            'extmetadata' => ['LicenseShortName' => ['value' => $license], 'Artist' => ['value' => $artist], 'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0']],
        ]]]]]]),
        'upload.wikimedia.org/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        'thumb.wikimedia.org/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
    ]);
}

it('stores a free picture with its maker and licence, not yet visible', function () {
    fakeCommons();

    $this->artisan('photos:fetch', ['--model' => $this->a4->id])->assertSuccessful();

    $photo = ModelPhoto::sole();
    expect($photo->car_model_id)->toBe($this->a4->id)
        ->and($photo->author)->toBe('Jan Jansen')
        ->and($photo->license)->toBe('CC BY-SA 4.0')
        ->and($photo->source_url)->toBe('https://commons.wikimedia.org/wiki/File:Audi_A4.jpg')
        ->and($photo->approved)->toBeFalse();
    Storage::disk('public')->assertExists($photo->path);
});

it('skips a picture that is not free to use, or without a maker to name', function (string $license, string $artist) {
    fakeCommons($license, $artist);

    $this->artisan('photos:fetch', ['--model' => $this->a4->id])->assertSuccessful();

    expect(ModelPhoto::count())->toBe(0);
})->with([['CC BY-NC 4.0', 'Jan'], ['CC BY-ND 2.0', 'Jan'], ['All rights reserved', 'Jan'], ['CC BY 4.0', '']]);

it('shows only an approved picture, with the credit, on the model page', function () {
    $photo = ModelPhoto::create([
        'car_model_id' => $this->a4->id, 'path' => 'cars/a4.jpg', 'width' => 960, 'height' => 540, 'author' => 'Jan Jansen',
        'license' => 'CC BY-SA 4.0', 'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0', 'source_url' => 'https://commons.wikimedia.org/wiki/File:Audi_A4.jpg',
    ]);

    $this->get('/audi/a4')->assertOk()->assertDontSee('cars/a4.jpg', false);

    $photo->update(['approved' => true]);

    $this->get('/audi/a4')->assertOk()->assertSee('storage/cars/a4.jpg', false)->assertSee('Jan Jansen')->assertSee('CC BY-SA 4.0')->assertSee('Wikimedia Commons');
});

it('shows the picture on the generation and year pages only after a plate search for that model', function () {
    ModelPhoto::create([
        'car_model_id' => $this->a4->id, 'path' => 'cars/a4.jpg', 'width' => 960, 'height' => 540, 'author' => 'Jan Jansen',
        'license' => 'CC BY-SA 4.0', 'source_url' => 'https://commons.wikimedia.org/wiki/File:Audi_A4.jpg', 'approved' => true,
    ]);

    // someone who just browses sees no picture there
    $this->get('/audi/a4/b8')->assertOk()->assertDontSee('cars/a4.jpg', false);
    $this->get('/audi/a4/b8/2010')->assertOk()->assertDontSee('cars/a4.jpg', false);

    rdwHasAudi(2010);
    $this->followingRedirects()->post('/kenteken', ['kenteken' => 'AB-123-C'])->assertOk()->assertSee('cars/a4.jpg', false)->assertSee('Jan Jansen');
    $this->get('/audi/a4/b8')->assertOk()->assertSee('cars/a4.jpg', false);
});

it('removes the file when the picture is removed', function () {
    fakeCommons();
    $this->artisan('photos:fetch', ['--model' => $this->a4->id]);
    $photo = ModelPhoto::sole();

    $photo->delete();

    Storage::disk('public')->assertMissing($photo->path);
});

it('has a page in the admin to approve pictures', function () {
    config(['site.admin_emails' => ['baas@example.nl']]);
    $user = User::factory()->create(['email' => 'baas@example.nl']);

    $this->actingAs($user)->get('/admin/model-photos')->assertOk()->assertSee('Autofoto');
});

it('accepts the thumbnail address Commons really gives, on thumb.wikimedia.org, without its tracking parameters', function () {
    fakeCommons(thumb: 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/33/Audi.jpg/960px-Audi.jpg?utm_source=commons.wikimedia.org');
    $this->artisan('photos:fetch', ['--model' => $this->a4->id])->assertSuccessful();

    expect(ModelPhoto::count())->toBe(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/33/Audi.jpg/960px-Audi.jpg');
});

it('does not fetch a thumbnail from any other host', function () {
    fakeCommons(thumb: 'https://thumb.wikimedia.org.example.com/Audi.jpg');
    $this->artisan('photos:fetch', ['--model' => $this->a4->id])->assertSuccessful();

    expect(ModelPhoto::count())->toBe(0);
});
