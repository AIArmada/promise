<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FAQRCode\Google2FA;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AppAuthentication::class, static fn (Application $app): AppAuthentication => (new AppAuthentication($app->make(Google2FA::class)))
            ->codeWindow(1));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Migrator::withoutMigrations([
            base_path('vendor/aiarmada/authz/database/migrations/2000_02_01_000002_create_authz_permission_tables.php'),
        ]);
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(function (): Password {
            $rule = Password::min(8);

            return app()->isProduction()
                ? $rule
                    ->min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : $rule;
        });
    }
}
