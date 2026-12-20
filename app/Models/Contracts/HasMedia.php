<?php

namespace App\Models\Contracts;

use App\Filament\Resources\Resource;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia as BaseHasMedia;

interface HasMedia extends BaseHasMedia
{
    /** @return Collection<string, string> */
    public function getAvailableMediaCollections();

    /** @return  class-string<Resource> */
    public static function getFilamentResource(): string;
}
