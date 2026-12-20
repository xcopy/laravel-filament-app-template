<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as BaseRoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Schemas\Components\Section;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class RoleResource extends BaseRoleResource
{
    public static function canGloballySearch(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return array_merge(parent::getPages(), [
            'index' => ListRoles::route('/'),
            'edit' => EditRole::route('/{record}/edit'),
        ]);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Number::abbreviate(static::getEloquentQuery()->count(), 1, 2);
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'gray';
    }

    public static function table(Table $table): Table
    {
        $table = parent::table($table);

        collect($table->getRecordActions())
            ->each(fn ($action) => $action->iconButton());

        return $table;
    }

    public static function getResourceEntitiesSchema(): ?array
    {
        $resources = collect(FilamentShield::getResources())
            ->map(function (array $resource) {
                $resource['permissions'] = collect($resource['permissions'])
                    ->map(function (array $item) use ($resource) {
                        $model = str($resource['model'])
                            ->kebab()
                            ->toString();

                        if (
                            str_starts_with($item['key'], 'transit:')
                            && $item['key'] !== 'transit:' . $model
                        ) {
                            [, $name] = explode(':', $item['label']);

                            $item['label'] = str($name)
                                ->headline()
                                ->wrap('"', '"')
                                ->prepend('Transit to ')
                                ->toString();
                        }

                        return $item;
                    })
                    ->all();

                return $resource;
            })
            ->all();

        return collect($resources)
            ->map(function (array $entity) {
                $sectionLabel = str($entity['model'])
                    ->headline()
                    ->toString();

                return Section::make($sectionLabel)
                    ->description(fn () => Utils::showModelPath($entity['modelFqcn']))
                    ->compact()
                    ->schema([
                        static::getCheckBoxListComponentForResource($entity),
                    ])
                    ->columnSpan(static::shield()->getSectionColumnSpan())
                    ->collapsible(false);
            })
            ->toArray();
    }

    public static function getResourcePermissionOptions(array $entity): array
    {
        return collect($entity['permissions'])
            ->mapWithKeys(fn (array $permission) => [$permission['key'] => $permission['label']])
            ->toArray();
    }
}
