<?php

namespace App\Filament\Clusters\Geography;

use App\Filament\Clusters\Cluster;
use BackedEnum;
use Filament\Panel;

class GeographyCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = 'carbon-location';

    public static function getNavigationLabel(): string
    {
        return __('Geography');
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return 'admin/geography';
    }
}
