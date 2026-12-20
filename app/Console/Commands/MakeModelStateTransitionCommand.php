<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Description('Create a model state transition class.')]
#[Signature('app:make-model-state-transition {--m|model= : The model name} {--f|from= : The optional source state name} {--t|to= : The destination state name}')]
class MakeModelStateTransitionCommand extends Command
{
    public function handle(): int
    {
        $model = $this->option('model');
        $from = $this->option('from');
        $to = $this->option('to');

        if (! is_string($model) || ! $this->isValidModelName($model)) {
            $this->error('Provide a valid model name using --model.');

            return self::FAILURE;
        }

        if ($from !== null && (! is_string($from) || ! $this->isValidStateName($from))) {
            $this->error('Provide a valid source state name using --from.');

            return self::FAILURE;
        }

        if (! is_string($to) || ! $this->isValidStateName($to)) {
            $this->error('Provide a valid destination state name using --to.');

            return self::FAILURE;
        }

        $modelName = class_basename($model);
        $toClass = $this->stateClassName($to);
        $transitionClass = $from === null
            ? "To{$toClass}"
            : "{$this->stateClassName($from)}To{$toClass}";
        $transitionsDirectory = app_path("States/{$modelName}/Transitions");
        $filePath = "{$transitionsDirectory}/{$transitionClass}.php";

        if (File::exists($filePath)) {
            $this->error("The state transition already exists: {$filePath}.");

            return self::FAILURE;
        }

        $contents = sprintf(
            <<<'PHP'
            <?php

            namespace App\States\%1$s\Transitions;

            use App\States\%1$s\%3$s;
            use App\States\Transition;

            class %2$s extends Transition
            {
                protected function to(): string
                {
                    return %3$s::class;
                }
            }
            PHP,
            $modelName,
            $transitionClass,
            $toClass
        );

        File::ensureDirectoryExists($transitionsDirectory);

        if (File::put($filePath, $contents) === false) {
            $this->error("Unable to create {$filePath}.");

            return self::FAILURE;
        }

        $this->info("Created the {$transitionClass} state transition.");

        return self::SUCCESS;
    }

    private function isValidModelName(string $model): bool
    {
        foreach (explode('\\', $model) as $segment) {
            if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $segment) !== 1) {
                return false;
            }
        }

        return true;
    }

    private function isValidStateName(string $state): bool
    {
        return preg_match('/\A[A-Za-z][A-Za-z0-9]*(?:[_-][A-Za-z0-9]+)*\z/', $state) === 1;
    }

    private function stateClassName(string $state): string
    {
        return Str::studly(Str::snake(str_replace('-', '_', $state)));
    }
}
