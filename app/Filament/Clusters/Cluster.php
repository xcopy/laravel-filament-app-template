<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster as BaseCluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;

abstract class Cluster extends BaseCluster
{
    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getClusterBreadcrumb(): ?string
    {
        return static::getNavigationLabel();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return str(class_basename(static::class))
            ->remove('Cluster')
            ->plural()
            ->kebab()
            ->prepend('admin/')
            ->value();
    }

    public static function getNavigationGroup(): string
    {
        return __('Administration');
    }
}
