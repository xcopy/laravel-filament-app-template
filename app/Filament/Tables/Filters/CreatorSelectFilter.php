<?php

namespace App\Filament\Tables\Filters;

use App\Models\User;
use Filament\Tables\Filters\SelectFilter;

class CreatorSelectFilter extends SelectFilter
{
    public static function getDefaultName(): ?string
    {
        return 'created_by';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Created By'))
            ->relationship('creator', 'last_name')
            ->getOptionLabelFromRecordUsing(fn (User $record) => $record->display_label)
            ->searchable(['last_name', 'first_name'])
            ->preload();
    }
}
