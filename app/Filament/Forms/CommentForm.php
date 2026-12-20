<?php

namespace App\Filament\Forms;

use Jenishev\Filament\Forms\Components\DescriptionTextarea;

class CommentForm
{
    public static function make(): array
    {
        return [
            DescriptionTextarea::make('comment')
                ->label(__('Comment (Optional)'))
                ->rows(2),
        ];
    }
}
