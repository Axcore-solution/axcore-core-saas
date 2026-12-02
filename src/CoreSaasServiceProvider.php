<?php

namespace Axcore\CoreSaas;

use Axcore\CoreSaas\Http\Middleware\EnsureSubscriptionActive;
use Axcore\CoreSaas\Http\Middleware\ResolveTenant;
use Axcore\CoreSaas\Services\LicenseReporter;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CoreSaasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/core-saas.php', 'core-saas');
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'core-saas');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'core-saas');
        $this->loadRoutesFrom(__DIR__.'/../routes/webhooks.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/locale.php');

        $this->publishes([
            __DIR__.'/../config/core-saas.php' => config_path('core-saas.php'),
        ], 'core-saas-config');

        $router->aliasMiddleware('locale', \Axcore\CoreSaas\Http\Middleware\SetLocale::class);
        $router->aliasMiddleware('tenant', ResolveTenant::class);
        $router->aliasMiddleware('subscription.active', EnsureSubscriptionActive::class);

        if ($this->app->runningInConsole()) {
            $this->commands([\Axcore\CoreSaas\Console\GeoUpdate::class]);
            $this->app->booted(function () {
                $this->app->make(\Illuminate\Console\Scheduling\Schedule::class)
                    ->call(fn () => app(LicenseReporter::class)->reportAll())
                    ->hourly()
                    ->name('core-saas:license-report')
                    ->withoutOverlapping();
                $this->app->make(\Illuminate\Console\Scheduling\Schedule::class)
                    ->command('core:geo-update')->monthlyOn(3, '04:00')->name('core-saas:geo-update')->withoutOverlapping();
            });
        }
    }
}
