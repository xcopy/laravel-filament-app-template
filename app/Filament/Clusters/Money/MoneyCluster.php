<?php

namespace App\Filament\Clusters\Money;

use App\Filament\Clusters\Cluster;
use BackedEnum;
use Filament\Panel;

class MoneyCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = 'carbon-currency-dollar';

    public static function getNavigationLabel(): string
    {
        return __('Money');
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return 'admin/money';
    }
}
