<?php

namespace App\Filament\Resources\Media\Tables;

use App\Filament\Forms\Components\SpatieMediaLibraryFileUploads;
use App\Filament\RelationManagers\MediaRelationManager;
use App\Jobs\OptimizeMedia;
use App\Models\Contracts\HasMedia;
use App\Models\Media;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Jenishev\Filament\Tables\Columns\IdColumn;
use Jenishev\Filament\Tables\Columns\NameColumn;
use Livewire\Component;
use Spatie\MediaLibrary\Support\File;

class MediaTable
{
    public static function configure(Table $table): Table
    {
        $livewire = $table->getLivewire();

        /** @var (Model&HasMedia)|null $ownerRecord */
        $ownerRecord = $livewire instanceof MediaRelationManager
            ? $livewire->getOwnerRecord()
            : null;

        $isSuperAdmin = user()->isSuperAdmin();

        $isOptimizing = function (Media $record) {
            $startedAt = $record->getOptimizingAt();

            return $startedAt && Carbon::parse($startedAt)->diffInMinutes(localNow()) < 10;
        };

        $recordUrl = fn (Media $record) => $isOptimizing($record)
            ? null
            : ($record->disk === 'public' ? $record->getUrl() : route('media.download', $record));

        return $table
            ->poll('5s')
            ->columns([
                IdColumn::make(),
                NameColumn::make()
                    ->limit(50)
                    ->tooltip(
                        fn (Media $record) => str($record->name)->length() > 50
                            ? $record->name
                            : null
                    )
                    ->searchable()
                    ->grow(),
                TextColumn::make('mime_type')
                    ->label(__('Type'))
                    ->formatStateUsing(fn (Media $record) => sprintf('%s (%s)', str($record->extension)->upper(), str($record->mime_type)->limit(20)))
                    ->sortable(),
                TextColumn::make('size')
                    ->label(__('Size'))
                    ->formatStateUsing(fn (Media $record) => $record->human_readable_size)
                    ->sortable()
                    ->alignEnd()
                    ->summarize(
                        Sum::make('size')
                            ->label(__('Total Size'))
                            ->formatStateUsing(fn ($state) => File::getHumanReadableSize($state))
                            ->visible($isSuperAdmin)
                    ),
                TextColumn::make('collection_name')
                    ->label(__('Collection'))
                    ->formatStateUsing(fn (Media $record) => __(str($record->collection_name)->headline()->value()))
                    ->sortable(),
                TextColumn::make('optimization_status')
                    ->label(__('Status'))
                    ->badge()
                    ->state(function (Media $record) use ($isOptimizing) {
                        if (! $record->isOptimizable()) {
                            return __('Ready');
                        }

                        if ($isOptimizing($record)) {
                            return __('Compressing');
                        }

                        if ($record->isOptimized()) {
                            return __('Optimized');
                        }

                        if ($record->getOptimizationAttempts() >= 3) {
                            return __('Compression error');
                        }

                        return __('Queued');
                    })
                    ->color(fn (string $state) => match ($state) {
                        __('Ready'), __('Optimized') => 'success',
                        __('Compressing') => 'warning',
                        __('Compression error') => 'danger',
                        default => 'gray',
                    })
                    ->summarize(
                        Count::make()
                            ->label(__('Optimized'))
                            ->query(fn ($query) => $query->where('custom_properties->optimized', true))
                            ->numeric(0)
                            ->visible($isSuperAdmin)
                    ),
                TextColumn::make('model_type')
                    ->label(__('Model Type'))
                    ->visible($isSuperAdmin)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('model_id')
                    ->label(__('Model ID'))
                    ->visible($isSuperAdmin)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->userstampColumns()
            ->timestampColumns()
            ->filters([
                SelectFilter::make('model_type')
                    ->label(__('Model'))
                    ->options(Media::groupBy('model_type')->pluck('model_type', 'model_type'))
                    ->visible($isSuperAdmin),
                SelectFilter::make('mime_type')
                    ->label(__('MIME Type'))
                    ->options(Media::groupBy('mime_type')->pluck('mime_type', 'mime_type'))
                    ->visible($isSuperAdmin),
                SelectFilter::make('collection_name')
                    ->label(__('Collection'))
                    ->options(function () use ($ownerRecord) {
                        if ($ownerRecord !== null) {
                            return $ownerRecord
                                ->getAvailableMediaCollections()
                                ->mapWithKeys(fn ($label, $key) => [$key => $label])
                                ->all();
                        }

                        return [];
                    }),
                TernaryFilter::make('optimized')
                    ->label(__('Optimization'))
                    ->placeholder(__('All'))
                    ->trueLabel(__('Optimized'))
                    ->falseLabel(__('Not optimized'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereJsonContains('custom_properties->optimized', true),
                        false: fn (Builder $query) => $query->where(function (Builder $query) {
                            $query
                                ->whereNull('custom_properties->optimized')
                                ->orWhereJsonContains('custom_properties->optimized', false);
                        }),
                        blank: fn (Builder $query) => $query
                    ),
                TrashedFilter::make(),
            ])
            ->groups([
                Group::make('mime_type')
                    ->label(__('Type'))
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn (Media $record) => str($record->extension)->upper()),
                Group::make('collection_name')
                    ->label(__('Collection'))
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn (Media $record) => __(str($record->collection_name)->headline()->value())),
            ])
            ->headerActions([
                Action::make('upload')
                    ->label(__('Create'))
                    ->icon('fas-plus')
                    ->authorize('create:media')
                    ->modalHeading('') // empty string
                    ->schema(function () use ($ownerRecord) {
                        if ($ownerRecord instanceof Model) {
                            return collect(SpatieMediaLibraryFileUploads::make($ownerRecord))
                                ->map(
                                    fn (SpatieMediaLibraryFileUpload $fileUpload) => $fileUpload
                                        ->model($ownerRecord)
                                        ->filterMediaUsing(fn () => Collection::make())
                                )
                                ->all();
                        }

                        return null;
                    })
                    ->successNotificationTitle(__('Upload successful'))
                    ->failureNotificationTitle(__('Upload failed'))
                    ->visible($ownerRecord !== null)
                    ->after(fn (Component $livewire) => $livewire->dispatch('media-created')),
            ])
            ->recordActionsAlignment('end')
            ->recordActions([
                Action::make('optimize')
                    ->label(__('Optimize'))
                    ->icon(Heroicon::ArrowPath)
                    ->iconButton()
                    ->visible(
                        fn (Media $record) => $isSuperAdmin
                            && $record->isOptimizable()
                            && ! $record->isOptimized()
                    )
                    ->disabled($isOptimizing)
                    ->action(fn (Media $record) => OptimizeMedia::dispatchFor($record))
                    ->successNotificationTitle(__('Optimization queued')),
                ViewAction::make()
                    ->iconButton()
                    ->visible($isSuperAdmin)
                    ->schema([
                        Grid::make()->schema([
                            TextEntry::make('name'),
                            TextEntry::make('file_name'),
                            TextEntry::make('mime_type'),
                            TextEntry::make('uuid'),
                            TextEntry::make('model_type'),
                            TextEntry::make('model_id'),
                            TextEntry::make('disk'),
                            TextEntry::make('conversions_disk'),
                            TextEntry::make('size'),
                            TextEntry::make('human_readable_size'),
                            TextEntry::make('manipulations')
                                ->state(fn (Media $record) => json_encode($record->manipulations)),
                            TextEntry::make('custom_properties')
                                ->state(fn (Media $record) => json_encode($record->custom_properties)),
                            TextEntry::make('generated_conversions')
                                ->state(fn (Media $record) => json_encode($record->generated_conversions)),
                            TextEntry::make('responsive_images')
                                ->state(fn (Media $record) => json_encode($record->responsive_images)),
                        ]),
                        TextEntry::make('original_url')
                            ->url($recordUrl, shouldOpenInNewTab: true),
                    ])
                    ->modalWidth(Width::FourExtraLarge),
                DeleteAction::make()
                    ->iconButton()
                    ->disabled($isOptimizing)
                    ->tooltip(fn (Media $record) => $isOptimizing($record) ? __('Cannot be deleted during optimization') : null)
                    ->after(fn (Component $livewire) => $livewire->dispatch('media-deleted')),
                ForceDeleteAction::make()
                    ->iconButton(),
                RestoreAction::make()
                    ->iconButton()
                    ->after(fn (Component $livewire) => $livewire->dispatch('media-restored')),
            ])
            ->recordUrl($recordUrl, shouldOpenInNewTab: true)
            ->recordClasses(fn (Media $record) => $isOptimizing($record) ? 'opacity-60 cursor-not-allowed' : null);
    }
}
