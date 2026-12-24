<?php

namespace App\Filament\Clusters\Geography\Resources\Countries;

use App\Filament\Clusters\Geography\GeographyCluster;
use App\Filament\Clusters\Geography\Resources\Countries\Pages\ListCountries;
use App\Filament\Forms\Components\NameInput;
use App\Filament\Resources\Resource;
use App\Models\Country;
use App\Rules\LocationNameRule;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Jenishev\Filament\Tables\Columns\IdColumn;

// __('Country')
// __('Countries')
class CountryResource extends Resource
{
    protected static ?string $model = Country::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = GeographyCluster::class;

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                IdColumn::make(),
                TextColumn::make('code')
                    ->label(__('ISO Code'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('Country Name'))
                    ->sortable()
                    ->searchable()
                    ->grow(),
            ])
            ->filters([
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
                NameInput::make('code')
                    ->label(__('ISO Code'))
                    ->maxLength(2)
                    ->rules(['alpha:ascii'])
                    ->validationMessages([
                        'alpha' => __('The :attribute must contain English letters only.'),
                    ])
                    ->unique(Country::class)
                    ->afterStateUpdated(function (Set $set, $state) {
                        $set('code', str($state ?? '')->trim()->upper()->value());
                    })
                    ->validationAttribute(__('ISO Code')),
                NameInput::make('name')
                    ->label(__('Country Name'))
                    ->rule(new LocationNameRule)
                    ->unique(Country::class),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCountries::route('/'),
        ];
    }
}
