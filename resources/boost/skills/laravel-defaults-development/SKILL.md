---
name: laravel-defaults-development
description: >
  Review and apply Hamforge development defaults in a Laravel 13 application.
license: MIT
metadata:
  author: hamforge
---

# Laravel Defaults

Use this skill to review or apply Laravel Defaults in an application.

## Requirements

- Laravel 13 and PHP 8.5 or later in the PHP 8 series.
- Composer for PHP packages and npm for JavaScript dependencies.

## Workflow

1. If the package is missing and the user wants to install it, run `composer require --dev hamforge/laravel-defaults`.
2. Run `php artisan hamforge:defaults --no-interaction` from the application's root to preview the available changes.
3. Run `php artisan hamforge:defaults` in an interactive terminal to choose packages and confirm each proposed change.
4. Review the resulting Git diff and run the checks for any tools the project adopted.

The command can add missing `.gitignore` rules, install selected dependencies, and offer shared configs and scripts when the corresponding tools are installed. An existing custom config or conflicting script is shown for review. Applying the defaults preserves existing definitions.

## Examples

- On a fresh project, preview optional packages, install the selected tools, then confirm which missing configs and scripts to add.
- On an existing project, use the read-only preview to compare local tool configuration and scripts.

## Anti-patterns

- Treating a preview as authorization to install a package or edit the application.
- Overwriting a customized config or repurposing a conflicting script without reviewing the project conventions.
- Assuming dependency installation creates a Filament panel or grants panel access.
