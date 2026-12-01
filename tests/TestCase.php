<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Tests;

use LaravelDefaults\LaravelDefaults\LaravelDefaultsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LaravelDefaultsServiceProvider::class,
        ];
    }
}
