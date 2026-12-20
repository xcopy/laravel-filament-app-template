<?php

namespace App\Filament\Forms\Components;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;

class UserSelect
{
    public static function make(string $name, ?string $relationship = null): Select
    {
        $relationship ??= relationshipName($name);

        return Select::make($name)
            ->label(__('User'))
            ->relationship(
                $relationship,
                'last_name',
                modifyQueryUsing: function (Builder $query) {
                    /** @var Builder<User> $query */
                    $query
                        ->withoutRole(RoleEnum::SuperAdmin)
                        ->orderBy('last_name');
                }
            )
            ->getOptionLabelFromRecordUsing(fn (User $record) => $record->full_name)
            ->searchable(['last_name', 'first_name'])
            ->preload();
    }
}
