<?php

namespace App\Support;

use App\States\State;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Database\Eloquent\Model;

final class StatePermissionName
{
    /**
     * @param  class-string<State>|State  $state
     * @param  class-string<Model>|Model|null  $model
     */
    public static function make(
        string|State $state,
        string|Model|null $model = null
    ): string {
        $config = config('filament-shield.permissions');
        $separator = $config['separator'];
        $case = $config['case'];

        $affix = $state::getMorphClass();
        $subject = $model !== null ? class_basename($model) : '';

        $builder = FilamentShield::defaultPermissionKeyBuilder(
            affix: $affix,
            separator: $separator,
            subject: $subject,
            case: $case
        );

        return str($builder)
            ->trim($separator)
            ->prepend($separator)
            ->prepend('transit')
            ->value();
    }
}
