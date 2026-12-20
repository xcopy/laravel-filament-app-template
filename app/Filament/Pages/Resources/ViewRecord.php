<?php

namespace App\Filament\Pages\Resources;

use App\Filament\Actions\ChangeStateAction;
use App\Filament\Resources\Resource;
use App\Models\Contracts\Stateful;
use App\States\State;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord as BaseViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewRecord extends BaseViewRecord
{
    protected function getListeners()
    {
        return array_fill_keys([
            'media-created',
            'media-deleted',
            'media-restored',
            'state-changed',
        ], '$refresh');
    }

    protected function getHeaderActions(): array
    {
        $actions = [
            RestoreAction::make(),
        ];

        $recordActions = [];

        /** @var class-string<Resource> $resource */
        $resource = static::getResource();

        if ($resource::hasPage('edit')) {
            $recordActions[] = EditAction::make();
        }

        $changeStateAction = ChangeStateAction::make();

        if ($this->getRecord() instanceof Stateful && $changeStateAction->isAuthorized()) {
            $recordActions[] = $changeStateAction;
        }

        if ($recordActions !== []) {
            $actions[] = ActionGroup::make($recordActions)->button();
        }

        return $actions;
    }

    public function content(Schema $schema): Schema
    {
        $content = parent::content($schema);

        $record = $this->record;

        if (! $record instanceof Stateful) {
            return $content;
        }

        /** @var State $from */
        $from = $record->getAttribute('state');

        $warnings = collect($from->transitionableStateInstances())
            ->mapWithKeys(fn (State $to) => [$to->label() => $from->blockers($to::class, $record)])
            ->reject(fn ($blockers) => $blockers->isEmpty());

        if ($warnings->isNotEmpty()) {
            $components = $content->getComponents();

            $schema = $warnings
                ->map(fn ($items, $label) => TextEntry::make($label)
                    ->label(__('To transition to ":status" status, the following blockers must be resolved:', ['status' => $label]))
                    ->state(
                        fn () => str($items->map(fn ($item) => "<li>{$item}</li>")->implode(''))
                            ->wrap('<ul class="list-decimal list-inside">', '</ul>')
                            ->toHtmlString()
                    ))
                ->all();

            array_unshift(
                $components,
                Section::make()
                    ->schema($schema)
                    ->extraAttributes(['class' => 'warning'])
            );

            $content->components($components);
        }

        return $content;
    }
}
