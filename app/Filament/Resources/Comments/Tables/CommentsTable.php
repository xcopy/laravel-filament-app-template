<?php

namespace App\Filament\Resources\Comments\Tables;

use App\Filament\Tables\Columns\UserstampColumn;
use App\Filament\Tables\Filters\CreatorSelectFilter;
use App\Models\Activity;
use App\Models\Comment;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Jenishev\Filament\Tables\Columns\IdColumn;
use Jenishev\Filament\Tables\Columns\TimestampColumn;

class CommentsTable
{
    public static function configure(Table $table): Table
    {
        $formatStateUsing = function (Comment $record, $state) {
            $state = nl2br(e($state));

            /** @var Activity|null $lastUpdatedActivity */
            $lastUpdatedActivity = $record
                ->activities()
                ->where('event', 'updated')
                ->latest()
                ->first();

            if ($lastUpdatedActivity instanceof Activity) {
                $updatedAt = $lastUpdatedActivity
                    ->created_at
                    ->timezone(config('filament.timezone'))
                    ->default(config('filament.default_date_time_display_format'));

                $state .= '<div class="text-gray-500 text-xs">' . __('Updated :at', ['at' => $updatedAt]) . '</div>';
            }

            return $state;
        };

        return $table
            ->columns([
                IdColumn::make(),
                UserstampColumn::make('user.last_name')
                    ->label(__('Created By'))
                    ->toggleable(false)
                    ->placeholder(__('System'))
                    ->searchable(['last_name', 'first_name']),
                TimestampColumn::make('created_at')
                    ->label(__('Created At'))
                    ->toggleable(false),
                TextColumn::make('content')
                    ->label(__('Content'))
                    ->formatStateUsing($formatStateUsing)
                    ->html()
                    ->wrap()
                    ->grow()
                    ->searchable(),
            ])
            ->filters([
                CreatorSelectFilter::make('user_id')
                    ->relationship('user', 'last_name'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->modal()
                    ->schema([
                        TextEntry::make('content')
                            ->hiddenLabel()
                            ->formatStateUsing($formatStateUsing)
                            ->html(),
                    ]),
                EditAction::make()
                    ->iconButton()
                    ->visible(
                        fn (Comment $record) => $record
                            ->created_at
                            ->diffInMinutes(localNow()) <= 5
                    ),
                DeleteAction::make()
                    ->iconButton(),
            ])
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
