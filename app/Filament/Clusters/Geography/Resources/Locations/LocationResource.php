<?php

namespace App\Filament\Clusters\Geography\Resources\Locations;

use App\Filament\Clusters\Geography\GeographyCluster;
use App\Filament\Clusters\Geography\Resources\Locations\Pages\ListLocations;
use App\Filament\Forms\Components\CountrySelect;
use App\Filament\Forms\Components\NameInput;
use App\Filament\Resources\Resource;
use App\Models\Country;
use App\Models\Location;
use App\Rules\LocationNameRule;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Jenishev\Filament\Tables\Columns\IdColumn;

// __('Location')
// __('Locations')
class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = GeographyCluster::class;

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                IdColumn::make(),
                TextColumn::make('name')
                    ->label(__('Location Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('country.name')
                    ->label(__('Country'))
                    ->searchable()
                    ->sortable()
                    ->grow(),
            ])
            ->filters([
                SelectFilter::make('country_id')
                    ->label(__('Country'))
                    ->options(Country::query()->pluck('name', 'id')),
                TrashedFilter::make(),
            ])
            ->pushRecordActions([
                DeleteAction::make()->iconButton(),
                RestoreAction::make()->iconButton(),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                CountrySelect::make()
                    ->required(),
                NameInput::make('name')
                    ->label(__('Location Name'))
                    ->rule(new LocationNameRule)
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('country_id', $get('country_id')),
                    )
                    ->validationMessages([
                        'unique' => __('This location already exists in the selected country.'),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocations::route('/'),
        ];
    }
}
