<?php

namespace App\Filament\Forms\Components;

use App\Models\Contracts\HasMedia;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Model;

class SpatieMediaLibraryFileUploads
{
    public static function make(Model&HasMedia $model): array
    {
        $mediaCollections = $model->getAvailableMediaCollections();

        if (! $mediaCollections->contains(fn ($label, $key) => $key === 'files')) {
            $mediaCollections->put('files', __('Files'));
        }

        return $mediaCollections
            // always keep default "files" collection
            ->reject(fn ($label, $key) => $key !== 'files' && $model->hasMedia($key))
            ->map(
                fn ($label, $key) => SpatieMediaLibraryFileUpload::make($key)
                    ->label($label)
                    ->collection($key)
            )
            ->all();
    }
}
