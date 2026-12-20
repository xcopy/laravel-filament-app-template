<?php

namespace App\Filament\Support\Components;

use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class RolesSelect
{
    /**
     * @param  class-string<Select|SelectFilter>  $component
     * @return Select|SelectFilter
     */
    public static function make(string $component)
    {
        return $component::make('roles')
            ->label(__('Roles'))
            ->relationship(
                'roles',
                'name',
                modifyQueryUsing: fn (Builder $query) => $query
                    ->whereNot('name', Utils::getSuperAdminName())
                    ->orderBy('name')
            )
            ->multiple()
            ->searchable()
            ->preload();
    }
}
