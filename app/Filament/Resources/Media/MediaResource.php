<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Resource;
use App\Models\Contracts\HasMedia;
use App\Models\Media;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = 'carbon-volume-file-storage';

    public static function shouldRegisterNavigation(): bool
    {
        return user()->isSuperAdmin();
    }

    public static function getNavigationGroup(): string
    {
        return __('Administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('Files');
    }

    public static function getModelLabel(): string
    {
        return __('File');
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        /** @var Model&Media $record */
        $record->loadMissing('model');

        $model = $record->model;

        if (! $model instanceof HasMedia) {
            return null;
        }

        $resource = $model::getFilamentResource();

        return $resource::getUrl('view', ['record' => $record->model_id]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
        ];
    }
}
