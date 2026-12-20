<?php

namespace App\Filament\Actions;

use App\Models\Contracts\Commentable;
use App\Models\Contracts\Stateful;
use App\States\State;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use LogicException;

class ChangeStateAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'change-state';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Change state'))
            ->icon(Heroicon::ArrowPath)
            ->color('warning')
            ->modalWidth(Width::Small)
            ->modalDescription(new HtmlString(
                '<span class="text-warning-700">' . __('Attention! State changes must be handled via transitions. This action should only be used in unforeseen circumstances.') . '</span>'
            ))
            ->visible(fn (Model $record) => $record instanceof Stateful)
            ->authorize(fn () => user()->hasFullAccess())
            ->schema([
                Select::make('state')
                    ->label(__('State'))
                    ->options(function (Model $record) {
                        $fromState = static::getState($record);

                        return collect($fromState::options())
                            ->reject(fn ($value, $key) => $key === $fromState::getMorphClass())
                            ->all();
                    })
                    ->required(),
            ])
            ->action(function (Model $record, array $data) {
                $fromState = static::getState($record);
                $toState = $fromState::instances()
                    ->first(fn (State $state) => $state::getMorphClass() === ($data['state'] ?? null));

                if (! $toState instanceof State) {
                    throw ValidationException::withMessages([
                        'state' => __('The selected state is invalid.'),
                    ]);
                }

                $toStateClass = $toState::class;
                $record->setAttribute('state', new $toStateClass($record));

                if (! $record->save()) {
                    throw new LogicException('The state could not be saved.');
                }

                if ($record instanceof Commentable) {
                    $record->comments()
                        ->create([
                            'user_id' => user()->getKey(),
                            'content' => __('changed status from ":from" to ":to" via "Change state" form', [
                                'from' => $fromState->label(),
                                'to' => $toState->label(),
                            ]),
                            'is_system' => true,
                        ]);
                }

                Notification::make()
                    ->title(__('Status changed'))
                    ->success()
                    ->send();
            })
            ->after(fn (Component $livewire) => $livewire->dispatch('state-changed'));
    }

    protected static function getState(?Model $model): State
    {
        $state = $model?->getAttribute('state');

        if (! $state instanceof State) {
            throw new LogicException(sprintf(
                'The state attribute on %s must be an instance of %s.',
                $model::class,
                State::class,
            ));
        }

        return $state;
    }
}
