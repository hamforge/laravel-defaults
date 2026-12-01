<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \LaravelDefaults\LaravelDefaults\LaravelDefaults
 */
class LaravelDefaults extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \LaravelDefaults\LaravelDefaults\LaravelDefaults::class;
    }
}
