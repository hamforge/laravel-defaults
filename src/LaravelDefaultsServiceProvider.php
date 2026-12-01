<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults;

use Illuminate\Support\ServiceProvider;
use LaravelDefaults\LaravelDefaults\Console\Commands\LaravelDefaultsCommand;

class LaravelDefaultsServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/laravel-defaults.php', 'laravel-defaults');

        $this->app->singleton(LaravelDefaults::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/laravel-defaults.php');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'laravel-defaults');

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'laravel-defaults');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/laravel-defaults.php' => config_path('laravel-defaults.php'),
        ], ['laravel-defaults', 'laravel-defaults-config']);

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/laravel-defaults'),
        ], ['laravel-defaults', 'laravel-defaults-views']);

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/laravel-defaults'),
        ], ['laravel-defaults', 'laravel-defaults-lang']);

        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/laravel-defaults'),
        ], ['laravel-defaults', 'laravel-defaults-assets']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['laravel-defaults', 'laravel-defaults-migrations']);

        $this->commands([
            LaravelDefaultsCommand::class,
        ]);
    }
}
