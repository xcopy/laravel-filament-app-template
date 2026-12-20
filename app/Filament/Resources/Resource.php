<?php

namespace App\Filament\Resources;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\RelationManagers\AddressesRelationManager;
use App\Filament\RelationManagers\CommentsRelationManager;
use App\Filament\RelationManagers\ContactsRelationManager;
use App\Filament\RelationManagers\MediaRelationManager;
use App\Models\Contracts\Addressable;
use App\Models\Contracts\Commentable;
use App\Models\Contracts\HasActivityLog;
use App\Models\Contracts\HasMedia;
use App\Models\Contracts\SoftDeletable;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;
use Filament\Resources\Resource as BaseResource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Number;
use Jenishev\Laravel\Contacts\Contracts\Contactable;

abstract class Resource extends BaseResource
{
    protected static bool $hasPages = true;

    public static function getModelLabel(): string
    {
        return __(str(class_basename(static::class))
            ->remove('Resource')
            ->headline()
            ->value());
    }

    public static function getNavigationLabel(): string
    {
        return __(str(class_basename(static::class))
            ->remove('Resource')
            ->pluralPascal()
            ->headline()
            ->value());
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getRelations(): array
    {
        $model = static::getModel();

        $rms = collect([
            HasMedia::class => MediaRelationManager::class,
            Addressable::class => AddressesRelationManager::class,
            Contactable::class => ContactsRelationManager::class,
            Commentable::class => CommentsRelationManager::class,
            HasActivityLog::class => ActivitiesRelationManager::class,
        ])
            ->filter(fn (string $rm, string $contract): bool => is_a($model, $contract, true))
            ->values()
            ->all();

        return static::mergeRelationManagers($rms, []);
    }

    /**
     * @param  array<class-string<RelationManager> | RelationGroup | RelationManagerConfiguration>  $rms
     * @param  array<string | int, class-string<RelationManager> | RelationGroup | RelationManagerConfiguration | mixed>  $relations
     * @return array<string | int, class-string<RelationManager> | RelationGroup | RelationManagerConfiguration | mixed>
     */
    protected static function mergeRelationManagers(array $rms, array $relations): array
    {
        $mergedRelations = [];

        foreach ($rms as $key => $rm) {
            if ($rm instanceof RelationGroup) {
                $mergedRelations[] = $rm;
            } elseif ($rm instanceof RelationManagerConfiguration) {
                $mergedRelations[$rm->relationManager::getRelationshipName()] = $rm;
            } elseif (is_string($rm)) {
                $mergedRelations[$rm::getRelationshipName()] = $rm;
            } else {
                $mergedRelations[$key] = $rm;
            }
        }

        foreach ($relations as $key => $relation) {
            if (is_int($key) && $relation instanceof RelationManagerConfiguration) {
                $mergedRelations[$relation->relationManager::getRelationshipName()] = $relation;
            } elseif (is_int($key) && is_string($relation)) {
                $mergedRelations[$relation::getRelationshipName()] = $relation;
            } elseif (is_int($key)) {
                $mergedRelations[] = $relation;
            } else {
                $mergedRelations[$key] = $relation;
            }
        }

        return $mergedRelations;
    }

    public static function form(Schema $schema): Schema
    {
        $basename = class_basename(static::getModel());

        /** @var class-string $class */
        $class = str(static::class)
            ->remove(class_basename(static::class))
            ->append("Schemas\\{$basename}Form")
            ->value();

        return class_exists($class)
            ? call_user_func([$class, 'configure'], $schema)
            : $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        $basename = class_basename(static::getModel());

        /** @var class-string $class */
        $class = str(static::class)
            ->remove(class_basename(static::class))
            ->append("Schemas\\{$basename}Infolist")
            ->value();

        return class_exists($class)
            ? call_user_func([$class, 'configure'], $schema)
            : $schema;
    }

    public static function table(Table $table): Table
    {
        $basename = str(class_basename(static::getModel()))
            ->pluralPascal()
            ->value();

        /** @var class-string $class */
        $class = str(static::class)
            ->remove(class_basename(static::class))
            ->append("Tables\\{$basename}Table")
            ->value();

        return class_exists($class)
            ? call_user_func([$class, 'configure'], $table)
            : $table;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Number::abbreviate(static::getEloquentQuery()->count(), 1, 2);
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'gray';
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        $recordRouteBindingEloquentQuery = parent::getRecordRouteBindingEloquentQuery();

        if (is_a(static::getModel(), SoftDeletable::class, true)) {
            $recordRouteBindingEloquentQuery
                ->withoutGlobalScopes([
                    SoftDeletingScope::class,
                ]);
        }

        return $recordRouteBindingEloquentQuery;
    }
}
