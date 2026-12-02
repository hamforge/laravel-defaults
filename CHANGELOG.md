# Release Notes

## v1.0.2 - 2026-12-02

### Fixed

- Align the Composer defaults with the shared SportForge and RankForge lint and test workflow.
- Remove the standalone Pint and Rector shortcuts from the offered defaults.
- Offer only missing scripts with available prerequisites. Keep existing project scripts and offer the browser script when a browser test directory exists.

## v1.0.1 - 2026-12-02

### Fixed

- Preserve existing permissions when applying Composer and npm scripts, npm overrides, and .gitignore rules.
- Create new .gitignore files without executable permissions.

## v1.0.0 - 2026-12-02

### Laravel Defaults v1.0.0

- Add an interactive `php artisan hamforge:defaults` command for Laravel 13 and PHP 8.5+.
- Review and apply shared `.gitignore` rules, opt-in Composer and npm dependencies, tool configs, and scripts.
- Preserve existing custom configs and script definitions, and preview without writing using `--no-interaction`.
- Include Blade-aware Pint scripts and a scoped Tailwind Typography dependency override.

Install as a development dependency:

```bash
composer require --dev hamforge/laravel-defaults



```
## Unreleased
