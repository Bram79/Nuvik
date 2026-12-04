<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ModelPhoto extends Model
{
    use FlushesSiteCache;

    protected $guarded = [];

    protected $casts = ['approved' => 'boolean'];

    protected static function booted(): void
    {
        // a removed picture must not stay behind on the server
        static::deleted(fn (self $photo) => Storage::disk('public')->delete($photo->path));
    }

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class);
    }
}
