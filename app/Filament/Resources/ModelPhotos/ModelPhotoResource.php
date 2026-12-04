<?php

namespace App\Filament\Resources\ModelPhotos;

use App\Filament\Resources\ModelPhotos\Pages\ManageModelPhotos;
use App\Models\ModelPhoto;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ModelPhotoResource extends Resource
{
    protected static ?string $model = ModelPhoto::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Inhoud';

    protected static ?string $navigationLabel = "Autofoto's";

    protected static ?string $modelLabel = 'autofoto';

    protected static ?string $pluralModelLabel = "Autofoto's";

    public static function table(Table $table): Table
    {
        return $table
            ->description("Vrije foto's van Wikimedia Commons (php artisan photos:fetch). Kijk of de foto bij het model past en keur hem dan goed. Pas dan zien bezoekers hem.")
            ->emptyStateHeading("Nog geen foto's")
            ->emptyStateDescription('Draai `php artisan photos:fetch`.')
            ->modifyQueryUsing(fn ($query) => $query->with('carModel.brand'))
            ->columns([
                ImageColumn::make('path')->label('Foto')->disk('public')->imageHeight(80),
                TextColumn::make('carModel.brand.name')->label('Merk'),
                TextColumn::make('carModel.name')->label('Model')->weight('bold')->searchable(),
                TextColumn::make('author')->label('Maker')->wrap()->placeholder('–'),
                TextColumn::make('license')->label('Licentie'),
                IconColumn::make('approved')->label('Zichtbaar')->boolean(),
            ])
            ->filters([TernaryFilter::make('approved')->label('Goedgekeurd')])
            ->recordActions([
                Action::make('approve')->label('Goedkeuren')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (ModelPhoto $record) => ! $record->approved)
                    ->action(fn (ModelPhoto $record) => $record->update(['approved' => true])),
                Action::make('hide')->label('Verbergen')->icon('heroicon-o-eye-slash')
                    ->visible(fn (ModelPhoto $record) => $record->approved)
                    ->action(fn (ModelPhoto $record) => $record->update(['approved' => false])),
                Action::make('source')->label('Bron')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (ModelPhoto $record) => $record->source_url)->openUrlInNewTab(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageModelPhotos::route('/')];
    }
}
