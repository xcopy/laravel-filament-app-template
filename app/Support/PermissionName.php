<?php

namespace App\Support;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Database\Eloquent\Model;

final class PermissionName
{
    /** @param  class-string<Model>|Model  $model */
    public static function make(
        string $affix,
        string|Model $model
    ): string {
        $config = config('filament-shield.permissions');

        return FilamentShield::defaultPermissionKeyBuilder(
            affix: $affix,
            separator: $config['separator'],
            subject: class_basename($model),
            case: $config['case']
        );
    }
}
