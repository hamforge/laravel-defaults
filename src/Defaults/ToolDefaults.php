<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Defaults;

use Illuminate\Support\Facades\Process;

final class ToolDefaults
{
    public const array CATALOG = [
        'Pint' => [
            'manifest' => 'composer.json',
            'requires' => ['vendor/bin/pint'],
            'configs' => ['pint.json' => []],
            'scripts' => ['lint' => 'pint --parallel --blade', 'lint:check' => 'pint --parallel --blade --test'],
        ],
        'Larastan' => [
            'manifest' => 'composer.json',
            'requires' => ['vendor/bin/phpstan', 'vendor/larastan/larastan/extension.neon'],
            'configs' => ['phpstan.neon' => ['phpstan.neon.dist', 'phpstan.dist.neon']],
            'scripts' => [
                'test:types' => 'phpstan --memory-limit=512M',
                'test:types:max' => 'phpstan --level=max --memory-limit=512M',
            ],
        ],
        'Rector' => [
            'manifest' => 'composer.json',
            'requires' => ['vendor/bin/rector', 'vendor/driftingly/rector-laravel/composer.json'],
            'configs' => ['rector.php' => []],
            'scripts' => ['refactor' => 'rector', 'test:refactor' => 'rector --dry-run'],
        ],
        'Pest type coverage' => [
            'manifest' => 'composer.json',
            'requires' => ['vendor/bin/pest', 'vendor/pestphp/pest-plugin-type-coverage/composer.json'],
            'configs' => [],
            'scripts' => ['test:type-coverage' => 'pest --type-coverage --memory-limit=512M'],
        ],
        'ESLint' => [
            'manifest' => 'package.json',
            'requires' => [
                'node_modules/.bin/eslint',
                'node_modules/@eslint/js/package.json',
                'node_modules/globals/package.json',
                'node_modules/eslint-config-prettier/package.json',
            ],
            'configs' => [
                'eslint.config.mjs' => ['eslint.config.js', 'eslint.config.cjs', 'eslint.config.ts', 'eslint.config.mts', 'eslint.config.cts'],
            ],
            'scripts' => [
                'test:scripts' => 'eslint "resources/js/**/*.js" "tests/JavaScript/**/*.js" "vite.config.*" "eslint.config.*" --no-error-on-unmatched-pattern --max-warnings=0',
            ],
        ],
        'Prettier' => [
            'manifest' => 'package.json',
            'requires' => ['node_modules/.bin/prettier', 'node_modules/prettier-plugin-tailwindcss/package.json'],
            'configs' => [
                '.prettierrc' => [
                    '.prettierrc.json', '.prettierrc.json5', '.prettierrc.yaml', '.prettierrc.yml', '.prettierrc.toml',
                    '.prettierrc.js', '.prettierrc.cjs', '.prettierrc.mjs', '.prettierrc.ts', '.prettierrc.cts', '.prettierrc.mts',
                    'prettier.config.js', 'prettier.config.cjs', 'prettier.config.mjs', 'prettier.config.ts', 'prettier.config.cts', 'prettier.config.mts',
                ],
                '.prettierignore' => [],
            ],
            'scripts' => [
                'lint' => 'prettier --write "resources/**/*.{js,css,json}" "tests/JavaScript/**/*.js" "*.{js,json}" "vite.config.*" "eslint.config.*" --no-error-on-unmatched-pattern',
                'test:web' => 'prettier --check "resources/**/*.{js,css,json}" "tests/JavaScript/**/*.js" "*.{js,json}" "vite.config.*" "eslint.config.*" --no-error-on-unmatched-pattern',
            ],
        ],
    ];

    public static function pintCanFormatBlade(): bool
    {
        $dependencies = [
            'node_modules/prettier/package.json',
            'node_modules/prettier-plugin-blade/package.json',
            'node_modules/prettier-plugin-tailwindcss/package.json',
        ];

        if (array_filter($dependencies, self::projectHas(...)) !== $dependencies) {
            return false;
        }

        $help = Process::path(base_path())->run([PHP_BINARY, base_path('vendor/bin/pint'), '--help']);

        return $help->successful() && str_contains($help->output(), '--blade');
    }

    public static function projectHas(string $relativePath): bool
    {
        return is_file(base_path($relativePath))
            || (PHP_OS_FAMILY === 'Windows' && str_starts_with($relativePath, 'node_modules/.bin/')
                && is_file(base_path($relativePath.'.cmd')));
    }
}
