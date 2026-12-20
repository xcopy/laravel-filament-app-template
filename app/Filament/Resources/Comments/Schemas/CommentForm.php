<?php

namespace App\Filament\Resources\Comments\Schemas;

use Filament\Schemas\Schema;
use Jenishev\Filament\Forms\Components\DescriptionTextarea;

class CommentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DescriptionTextarea::make('content')
                    ->label(__('Content'))
                    ->required()
                    ->rule('string')
                    ->columnSpanFull(),
            ]);
    }
}
