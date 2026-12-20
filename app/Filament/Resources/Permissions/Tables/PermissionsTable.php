<?php

namespace App\Filament\Resources\Permissions\Tables;

use App\Filament\Support\Components\RolesSelect;
use App\Filament\Tables\Columns\RolesColumn;
use App\Models\Permission;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Jenishev\Filament\Tables\Columns\IdColumn;

class PermissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IdColumn::make(),
                TextColumn::make('name')
                    ->label(__('Permission Name'))
                    ->sortable()
                    ->searchable()
                    ->alignEnd(),
                RolesColumn::make()
                    ->grow(),
            ])
            ->filters([
                RolesSelect::make(SelectFilter::class),
            ])
            ->groups([
                Group::make('name')
                    ->label(__('Resource'))
                    ->getKeyFromRecordUsing(
                        fn (Permission $record) => Str::afterLast($record->name, ':')
                    )
                    ->getTitleFromRecordUsing(
                        fn (Permission $record) => Str::headline(Str::afterLast($record->name, ':'))
                    )
                    ->orderQueryUsing(
                        fn (Builder $query, string $direction) => $query
                            ->orderByRaw("SUBSTRING_INDEX(name, ':', -1) {$direction}")
                    ),
            ])
            ->defaultGroup('name')
            ->recordActions([]);
    }
}
