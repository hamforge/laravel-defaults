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

Laravel Defaults requires Laravel 13 and PHP 8.5 or later in the PHP 8 series.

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

Run `php artisan hamforge:defaults` from a Laravel application.

The command previews `.gitignore` defaults for local and sensitive files,
dependencies and generated output, editors and operating systems, and AI tooling.
It appends the proposed rules by category after confirmation and preserves existing
lines and explicit exceptions. It compares literal patterns, so an existing broader
wildcard may already cover a proposed rule. The baseline leaves `.ai`,
`.agents`, and `.github/skills` available for project-owned instructions.

The package review shows which Composer and npm dependencies are declared directly,
resolved through the lockfile, or missing. Select the packages to add, then confirm.
The AWS SDK is a Composer application dependency. Development tools go into
Composer's development requirements or npm's development dependencies.
Selecting Filament adds the dependency. Panel setup is a separate step.
When installing Tailwind Typography, Laravel Defaults adds a scoped npm override
for `postcss-selector-parser` 6.1.5 to address
[GHSA-rj75-hqrm-r3gf](https://github.com/advisories/GHSA-rj75-hqrm-r3gf).
An existing scoped parser override is preserved.

When the corresponding tools are installed, the command offers their missing
configuration files and scripts. Customized configs are shown for review, and
alternate filenames and Prettier settings in `package.json` are recognized.

| Tool | Config | Scripts |
| --- | --- | --- |
| Pint | `pint.json` | Composer `lint`, `lint:check` |
| Larastan | `phpstan.neon` | Composer `test:types`, `test:types:max` |
| Rector | `rector.php` | Composer `refactor`, `test:refactor` |
| Pest type coverage | — | Composer `test:type-coverage` |
| ESLint | `eslint.config.mjs` | npm `test:scripts` |
| Prettier | `.prettierrc`, `.prettierignore` | npm `lint`, `test:web` |

The Pint scripts format Blade with `--blade`. They are offered when Pint supports
that flag and `prettier`, `prettier-plugin-blade`, and
`prettier-plugin-tailwindcss` are installed. The Pint config can still be added
without these frontend dependencies.

Existing script definitions, including aggregate `test` commands, are preserved.
When a script conflicts, the preview shows its current and proposed definitions.

Use `php artisan hamforge:defaults --no-interaction` to preview without writing files.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Laravel Defaults! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [hamforge](https://github.com/hamforge)
- [All Contributors](../../contributors)

## License

Laravel Defaults is open-sourced software licensed under the [MIT license](LICENSE.md).
