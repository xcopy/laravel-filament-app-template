<?php

namespace App\Filament\Clusters\Money\Resources\Currencies;

use App\Filament\Clusters\Money\MoneyCluster;
use App\Filament\Clusters\Money\Resources\Currencies\Pages\ListCurrencies;
use App\Filament\Forms\Components\NameInput;
use App\Filament\Resources\Resource;
use App\Models\Currency;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Jenishev\Filament\Tables\Columns\IdColumn;

// __('Currency')
// __('Currencies')
class CurrencyResource extends Resource
{
    protected static ?string $model = Currency::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = MoneyCluster::class;

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                IdColumn::make(),
                TextColumn::make('code')
                    ->label(__('Code'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('Currency Name'))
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
                TextInput::make('code')
                    ->label(__('Code'))
                    ->live(true)
                    ->required()
                    ->minLength(3)
                    ->maxLength(3)
                    ->unique(Currency::class)
                    ->rules(['alpha:ascii'])
                    ->afterStateUpdated(
                        fn (Set $set, $state) => $set(
                            'code',
                            str($state ?? '')->trim()->upper()->value()
                        )
                    ),
                NameInput::make('name')
                    ->label(__('Currency Name'))
                    ->required(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurrencies::route('/'),
        ];
    }
}
