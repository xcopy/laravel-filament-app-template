<?php

namespace App\Models\Concerns;

use App\Filament\Resources\Resource;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\InteractsWithMedia as BaseInteractsWithMedia;

trait InteractsWithMedia
{
    use BaseInteractsWithMedia;

    public function getAvailableMediaCollections()
    {
        // by default
        return new Collection;
    }

    /** @return  class-string<Resource> */
    public static function getFilamentResource(): string
    {
        // by default
        $basename = class_basename(static::class);

        return str($basename)
            ->remove('App\\Models\\')
            ->prepend('App\\Filament\\Resources\\', str($basename)->plural()->toString(), '\\')
            ->append('Resource')
            ->toString();
    }
}
