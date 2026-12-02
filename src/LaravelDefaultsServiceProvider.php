<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults;

use Illuminate\Support\ServiceProvider;
use LaravelDefaults\LaravelDefaults\Console\Commands\LaravelDefaultsCommand;

class LaravelDefaultsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([LaravelDefaultsCommand::class]);
        }
    }
}
