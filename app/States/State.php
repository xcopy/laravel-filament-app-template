<?php

namespace App\States;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use ReflectionClass;
use Spatie\ModelStates\Attributes\IgnoreSameState;
use Spatie\ModelStates\DefaultTransition;
use Spatie\ModelStates\State as BaseState;

#[IgnoreSameState]
abstract class State extends BaseState
{
    protected static ?string $color = 'gray';

    protected static ?int $sort = null;

    public function label(): string
    {
        // by default
        return __(str(class_basename(static::class))
            ->headline()
            ->prepend(':')
            ->prepend(str(static::class)->explode('\\')->get(2))
            ->value());
    }

    public function color(): ?string
    {
        return static::$color;
    }

    public function sort(): ?int
    {
        return static::$sort;
    }

    public static function options(): array
    {
        return static::instances()
            ->mapWithKeys(fn (State $state) => [
                $state::getMorphClass() => $state->label(),
            ])
            ->all();
    }

    /** @return Collection<string, object> */
    public static function instances(): Collection
    {
        return static::getStateMapping()
            ->map(
                fn (string $class) => (new ReflectionClass($class))
                    ->newInstanceWithoutConstructor()
            )
            ->sortBy(
                fn (State $state) => $state->sort() ?? PHP_INT_MAX
            );
    }

    /**
     * @param  class-string<State>|State  $from
     * @param  class-string<State>|State  $to
     * @return class-string<Transition>|null
     */
    public static function transitionClass($from, $to): ?string
    {
        return static::config()->resolveTransitionClass(
            $from::getMorphClass(),
            $to::getMorphClass(),
        );
    }

    /**
     * @param  class-string<State>|State  $from
     * @param  class-string<State>|State  $to
     */
    public static function hasCustomTransition($from, $to): bool
    {
        $class = static::transitionClass($from, $to);

        return $class !== null && $class !== DefaultTransition::class;
    }

    /** @return list<string> */
    public function configuredTransitions(): array
    {
        $prefix = static::getMorphClass() . '->';

        return collect(array_keys(static::config()->allowedTransitions))
            ->filter(fn (string $key) => str_starts_with($key, $prefix))
            ->map(fn (string $key) => substr($key, strlen($prefix)))
            ->values()
            ->all();
    }

    /** @param class-string<State>|State $target */
    public function blockers($target, Model $model): Collection
    {
        $class = static::transitionClass(static::class, $target);

        $blockers = $class && method_exists($class, 'blockers')
            ? (new $class($model))->blockers()
            : [];

        return collect($blockers);
    }
}
