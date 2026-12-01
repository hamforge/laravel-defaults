<div align="center">
    <h1>Laravel Defaults</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/hamforge/laravel-defaults"><img src="https://img.shields.io/packagist/v/hamforge/laravel-defaults.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/hamforge/laravel-defaults"><img src="https://img.shields.io/packagist/php-v/hamforge/laravel-defaults.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/hamforge/laravel-defaults"><img src="https://badge.laravel.cloud/badge/hamforge/laravel-defaults?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/hamforge/laravel-defaults/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/hamforge/laravel-defaults/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/hamforge/laravel-defaults"><img src="https://img.shields.io/packagist/dt/hamforge/laravel-defaults.svg?style=flat-square" alt="Total Downloads"></a>
</p>



## Installation

You can install the package via Composer:

```bash
composer require hamforge/laravel-defaults
```

You may publish all of the package's resources at once:

```bash
php artisan vendor:publish --tag="laravel-defaults"
```

Or, you may publish each resource individually:

### Publishing the Configuration File

```bash
php artisan vendor:publish --tag="laravel-defaults-config"
```

### Publishing and Running the Migrations

```bash
php artisan vendor:publish --tag="laravel-defaults-migrations"
php artisan migrate
```

### Publishing the Views

```bash
php artisan vendor:publish --tag="laravel-defaults-views"
```

### Publishing the Translations

```bash
php artisan vendor:publish --tag="laravel-defaults-lang"
```

### Publishing the Public Assets

```bash
php artisan vendor:publish --tag="laravel-defaults-assets"
```

## Usage

<!-- Add a basic usage example here. -->

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Laravel Defaults! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Josh Benham](https://github.com/hamforge)
- [All Contributors](../../contributors)

## License

Laravel Defaults is open-sourced software licensed under the [MIT license](LICENSE.md).
