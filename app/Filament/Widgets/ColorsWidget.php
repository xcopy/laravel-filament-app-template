<?php

namespace App\Filament\Widgets;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentColor;
use Filament\Widgets\Widget;

class ColorsWidget extends Widget implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.widgets.colors-widget';

    public function content(Schema $schema): Schema
    {
        $components = collect(FilamentColor::getColors())
            ->keys()
            ->map(
                fn ($value) => TextEntry::make($value)
                    ->hiddenLabel()
                    ->state($value)
                    ->badge()
                    ->color($value)
            );

        return $schema
            ->components([
                Grid::make(['default' => 4, 'md' => 6, 'lg' => 10])
                    ->schema($components->all()),
            ]);
    }

    public static function canView(): bool
    {
        return app()->isLocal() && user()->isSuperAdmin();
    }
}
