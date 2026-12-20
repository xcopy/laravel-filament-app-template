<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Support\Components\RolesSelect;
use App\Filament\Tables\Columns\RolesColumn;
use App\Models\User;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Jenishev\Filament\Tables\Columns\IdColumn;
use STS\FilamentImpersonate\Actions\Impersonate;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IdColumn::make(),
                TextColumn::make('full_name')
                    ->label(__('Full Name'))
                    ->sortable(['last_name', 'first_name'])
                    ->searchable(['last_name', 'first_name']),
                TextColumn::make('email')
                    ->label(__('Email'))
                    ->icon('heroicon-o-check-circle')
                    ->iconColor(fn (User $record) => $record->email_verified_at ? 'success' : 'gray')
                    ->searchable()
                    ->sortable(),
                RolesColumn::make(),
                IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean()
                    ->sortable(),
            ])
            ->userstampColumns()
            ->timestampColumns()
            ->filters([
                RolesSelect::make(SelectFilter::class),
                TernaryFilter::make('email_verified_at')
                    ->label(__('Email Verified'))
                    ->nullable(),
                TernaryFilter::make('is_active')
                    ->label(__('Active')),
                TrashedFilter::make(),
            ])
            ->pushRecordActions([
                Impersonate::make()
                    ->iconButton()
                    ->icon('fas-user-secret')
                    ->color('secondary'),
            ]);
    }
}
