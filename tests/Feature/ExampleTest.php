<?php

declare(strict_types=1);

use LaravelDefaults\LaravelDefaults\LaravelDefaults;

it('resolves the singleton', function () {
    expect(app(LaravelDefaults::class))->toBeInstanceOf(LaravelDefaults::class);
});

it('returns the same instance from the container', function () {
    expect(app(LaravelDefaults::class))->toBe(app(LaravelDefaults::class));
});

it('merges the package config', function () {
    expect(config('laravel-defaults.placeholder'))->toBe('default');
});

it('loads the package translations', function () {
    expect(trans('laravel-defaults::messages.placeholder'))->toBe('LaravelDefaults placeholder translation.');
});

it('loads the package views', function () {
    expect(view()->exists('laravel-defaults::placeholder'))->toBeTrue();
});

it('registers the artisan command', function () {
    $this->artisan('laravel-defaults:placeholder')
        ->expectsOutputToContain('LaravelDefaults placeholder command executed.')
        ->assertSuccessful();
});
