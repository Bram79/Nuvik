<?php

namespace App\Filament\Resources\ModelPhotos\Pages;

use App\Filament\Resources\ModelPhotos\ModelPhotoResource;
use Filament\Resources\Pages\ManageRecords;

class ManageModelPhotos extends ManageRecords
{
    protected static string $resource = ModelPhotoResource::class;
}
