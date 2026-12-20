<?php

namespace App\Filament\Actions;

use App\States\State;
use App\Support\StatePermissionName;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use LogicException;
use Spatie\ModelStates\Exceptions\CouldNotPerformTransition;

class TransitAction
{
    /** @param class-string<State> $stateClass */
    public static function make(
        string $stateClass,
        array $forms = [],
        ?Closure $success = null,
        ?Closure $failure = null
    ): ActionGroup {
        $actions = $stateClass::instances()
            ->map(fn (State $state) => static::makeAction(
                $state,
                $forms[$state::class] ?? $forms['*'] ?? null,
                $success,
                $failure
            ))
            ->values()
            ->all();

        return ActionGroup::make($actions)
            ->label(__('Status'))
            ->icon(Heroicon::ArrowPath)
            ->color('info')
            ->button()
            ->dropdownPlacement('bottom-end')
            ->visible(function (?Model $record, $livewire) {
                $record ??= static::getLivewireRecord($livewire);

                return user()->can('transit', [$record])
                    && static::getState($record)->transitionableStates() !== [];
            });
    }

    protected static function makeAction(
        State $toState,
        Closure|array|null $form = null,
        ?Closure $success = null,
        ?Closure $failure = null
    ): Action {
        $name = str('transitTo')
            ->append(str(class_basename($toState))->studly())
            ->value();

        return Action::make($name)
            ->modalHeading($toState->label())
            ->label($toState->label())
            ->color($toState->color() ?? 'gray')
            ->visible(function (?Model $record, $livewire) use ($toState) {
                $record ??= static::getLivewireRecord($livewire);

                return static::getState($record)->canTransitionTo($toState::class);
            })
            ->disabled(function (?Model $record, $livewire) use ($toState) {
                $record ??= static::getLivewireRecord($livewire);

                return static::getState($record)
                    ->blockers($toState, $record)
                    ->isNotEmpty();
            })
            ->authorize(function (?Model $record, $livewire) use ($toState) {
                $record ??= static::getLivewireRecord($livewire);

                return user()->can(StatePermissionName::make($toState, $record));
            })
            ->when(
                blank($form),
                fn (Action $action) => $action->requiresConfirmation(),
                fn (Action $action) => $action->schema(is_callable($form) ? $form : fn () => $form),
            )
            ->action(function (Action $action, Model $record, array $data) use ($toState, $success, $failure) {
                // current state
                $fromState = static::getState($record);

                try {
                    $data === []
                        ? $fromState->transitionTo($toState::class)
                        : $fromState->transitionTo($toState::class, $data);
                } catch (CouldNotPerformTransition $exception) {
                    $record->refresh();

                    $action->evaluate(
                        $failure,
                        compact('record', 'fromState', 'toState', 'data', 'exception')
                    );

                    Notification::make()
                        ->title(__('Transition is impossible'))
                        ->danger()
                        ->send();

                    return;
                }

                $record->refresh();

                $action->evaluate(
                    $success,
                    compact('record', 'fromState', 'toState', 'data')
                );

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

    protected static function getLivewireRecord(mixed $livewire): ?Model
    {
        return $livewire instanceof ViewRecord
            ? $livewire->getRecord()
            : null;
    }
}
