<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->defineFeatures();
        $this->configureGates();
        $this->configureLocalization();
        $this->configureModelStrictness();
        $this->configureDatabase();
        $this->configureDates();
        $this->configureUrls();
        $this->configureFilesystems();
    }

    protected function defineFeatures(): void {}

    protected function configureGates(): void
    {
        Gate::before(function (User $user, string $ability, array $arguments) {
            $subject = $arguments[0] ?? null;

            if ($user->isAdvancedAdmin()) {
                return
                    ! is_a($subject, config('permission.models.role'), true) &&
                    ! is_a($subject, config('permission.models.permission'), true);
            }

            return null;
        });

        Gate::define('viewPulse', fn (User $user) => $user->isSuperAdmin());
    }

    protected function configureLocalization(): void
    {
        Number::useLocale(config()->string('app.locale'));
        Number::useCurrency(config()->string('app.currency'));

        // ...
    }

    protected function configureModelStrictness(): void
    {
        Model::automaticallyEagerLoadRelationships();
        Model::shouldBeStrict(! app()->isProduction());
    }

    protected function configureDatabase(): void
    {
        DB::prohibitDestructiveCommands(app()->isProduction());
    }

    protected function configureUrls(): void
    {
        URL::forceHttps(config('app.force_https') ?? app()->isProduction());
    }

    protected function configureDates(): void
    {
        Date::use(CarbonImmutable::class); // avoids accidental mutation bugs

        Carbon::macro(
            'default',
            fn (string $format = 'd M, Y') => $this
                ->locale(app()->getLocale())
                ->translatedFormat($format)
        );
    }

    protected function configureFilesystems(): void
    {
        if (app()->isLocal()) {
            // remember: Laravel Cloud injects "private" disk in runtime
            // with the same credentials as in "s3" disk
            // and all media files have "disk: private"
            config(['filesystems.disks.private' => config('filesystems.disks.s3')]);
        }
    }
}
