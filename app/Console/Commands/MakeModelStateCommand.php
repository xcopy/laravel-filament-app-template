<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Description('Create an abstract model state class and its concrete states.')]
#[Signature('app:make-model-state {name? : The abstract state class name} {--m|model= : The model name} {--s|states= : A comma-separated list of state names} {--d|default= : The default state name}')]
class MakeModelStateCommand extends Command
{
    public function handle(): int
    {
        $model = $this->option('model');
        $states = $this->option('states');
        $defaultState = $this->option('default');
        $name = $this->argument('name');

        if (! is_string($model) || ! $this->isValidModelName($model)) {
            $this->error('Provide a valid model name using --model.');

            return self::FAILURE;
        }

        if (! is_string($states) || trim($states) === '') {
            $this->error('Provide a comma-separated list of states using --states.');

            return self::FAILURE;
        }

        $modelName = class_basename($model);
        $stateClassName = $modelName . 'State';

        if ($name !== null) {
            if (! is_string($name) || preg_match('/\A[A-Za-z][A-Za-z0-9]*(?:[\s_-]+[A-Za-z0-9]+)*\z/', $name) !== 1) {
                $this->error('The state class name may only contain letters, numbers, spaces, hyphens, and underscores.');

                return self::FAILURE;
            }

            $stateClassName = Str::studly($name);
        }

        $stateDefinitions = [];

        foreach (explode(',', $states) as $stateName) {
            $stateName = trim($stateName);

            if (preg_match('/\A[A-Za-z][A-Za-z0-9]*(?:[_-][A-Za-z0-9]+)*\z/', $stateName) !== 1) {
                $this->error('Each state name must start with a letter and contain only letters, numbers, underscores, or hyphens.');

                return self::FAILURE;
            }

            $stateValue = Str::snake(str_replace('-', '_', $stateName));
            $stateClass = Str::studly($stateValue);

            if (isset($stateDefinitions[$stateClass]) || $stateClass === $stateClassName) {
                $this->error("The state name [{$stateName}] conflicts with another generated class.");

                return self::FAILURE;
            }

            $stateDefinitions[$stateClass] = $stateValue;
        }

        if ($defaultState === null) {
            $defaultStateClass = array_key_first($stateDefinitions);
        } elseif (
            ! is_string($defaultState)
            || preg_match('/\A[A-Za-z][A-Za-z0-9]*(?:[_-][A-Za-z0-9]+)*\z/', $defaultState) !== 1
        ) {
            $this->error('The default state must be one of the state names provided using --states.');

            return self::FAILURE;
        } else {
            $defaultStateClass = Str::studly(Str::snake(str_replace('-', '_', $defaultState)));
        }

        if (! isset($stateDefinitions[$defaultStateClass])) {
            $this->error('The default state must be one of the state names provided using --states.');

            return self::FAILURE;
        }

        $statesDirectory = app_path("States/{$modelName}");
        $files = [
            "{$stateClassName}.php" => sprintf(
                <<<'PHP'
                <?php

                namespace App\States\%1$s;

                use App\States\State;
                use Spatie\ModelStates\StateConfig;

                abstract class %2$s extends State
                {
                    public static function config(): StateConfig
                    {
                        return parent::config()
                            ->default(%3$s::class);
                    }
                }
                PHP,
                $modelName,
                $stateClassName,
                $defaultStateClass
            ),
        ];

        foreach ($stateDefinitions as $stateClass => $stateValue) {
            $files["{$stateClass}.php"] = sprintf(
                <<<'PHP'
                <?php

                namespace App\States\%1$s;

                // __('%1$s:%2$s')
                class %3$s extends %4$s
                {
                    public static $name = '%5$s';
                }
                PHP,
                $modelName,
                Str::headline($stateValue),
                $stateClass,
                $stateClassName,
                $stateValue
            );
        }

        foreach (array_keys($files) as $fileName) {
            if (File::exists("{$statesDirectory}/{$fileName}")) {
                unset($files[$fileName]);
            }
        }

        if ($files === []) {
            $this->info("No new state classes were needed in App\\States\\{$modelName}.");

            return self::SUCCESS;
        }

        $baseClassCreated = isset($files["{$stateClassName}.php"]);
        $createdStateCount = count($files) - (int) $baseClassCreated;
        File::ensureDirectoryExists($statesDirectory);

        foreach ($files as $fileName => $contents) {
            $filePath = "{$statesDirectory}/{$fileName}";

            if (File::put($filePath, $contents) === false) {
                $this->error("Unable to create {$filePath}.");

                return self::FAILURE;
            }
        }

        if ($baseClassCreated) {
            $this->info(sprintf(
                'Created the %s abstract class and %d state classes in App\\States\\%s.',
                $stateClassName,
                $createdStateCount,
                $modelName
            ));
        } else {
            $this->info(sprintf(
                'Created %d new state classes in App\\States\\%s.',
                $createdStateCount,
                $modelName
            ));
        }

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
}
