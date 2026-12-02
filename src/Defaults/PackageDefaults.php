<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Defaults;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use JsonException;
use RuntimeException;
use stdClass;
use Throwable;

final class PackageDefaults
{
    private const array COMPOSER = [
        'require' => [
            'aws/aws-sdk-php',
            'filament/filament',
            'laravel/prompts',
            'livewire/livewire',
            'nunomaduro/essentials',
        ],
        'require-dev' => [
            'andreapollastri/checkpoint',
            'barryvdh/laravel-debugbar',
            'driftingly/rector-laravel',
            'hamforge/boost-github-workflow',
            'larastan/larastan',
            'pestphp/pest-plugin-type-coverage',
            'rector/rector',
        ],
    ];

    public const string TYPOGRAPHY = '@tailwindcss/typography';

    private const string TYPOGRAPHY_PARSER = 'postcss-selector-parser';

    private const string TYPOGRAPHY_PARSER_VERSION = '6.1.5';

    private const array NPM = [
        '@eslint/js',
        self::TYPOGRAPHY,
        'eslint',
        'eslint-config-prettier',
        'globals',
        'prettier',
        'prettier-plugin-blade',
        'prettier-plugin-tailwindcss',
    ];

    public function __construct(private readonly string $directory) {}

    /**
     * @return list<array{scope: string, name: string, status: string}>
     */
    public function review(): array
    {
        $rows = [];
        $composer = $this->readJson('composer.json');

        if ($composer !== null) {
            $locked = $this->readJson('composer.lock') ?? [];
            $resolved = array_merge($locked['packages'] ?? [], $locked['packages-dev'] ?? []);

            foreach (self::COMPOSER as $scope => $names) {
                foreach ($names as $name) {
                    $declared = isset($composer['require'][$name]) || isset($composer['require-dev'][$name]);
                    $rows[] = [
                        'scope' => $scope === 'require' ? 'Composer' : 'Composer dev',
                        'name' => $name,
                        'status' => $this->status($declared, in_array($name, array_column($resolved, 'name'), true)),
                    ];
                }
            }
        }

        $npm = $this->readJson('package.json');

        if ($npm !== null) {
            $locked = $this->readJson('package-lock.json') ?? [];

            foreach (self::NPM as $name) {
                $declared = isset($npm['dependencies'][$name]) || isset($npm['devDependencies'][$name]);
                $rows[] = [
                    'scope' => 'npm dev',
                    'name' => $name,
                    'status' => $this->status($declared, isset($locked['packages']['node_modules/'.$name])),
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  list<string>  $selected
     * @param  callable(string): void  $output
     */
    public function install(array $selected, callable $output): void
    {
        $npm = array_intersect(self::NPM, $selected);

        if ($npm !== []) {
            $manifest = $this->readJson('package.json') ?? [];
            $manager = $manifest['packageManager'] ?? 'npm';

            if (($manager !== 'npm' && ! str_starts_with($manager, 'npm@'))
                || File::exists($this->directory.'/bun.lock')
                || File::exists($this->directory.'/bun.lockb')
                || File::exists($this->directory.'/pnpm-lock.yaml')
                || File::exists($this->directory.'/yarn.lock')) {
                throw new RuntimeException('This project appears to use another JavaScript package manager. npm installation was skipped.');
            }
        }

        $commands = [
            [['composer', 'require', '--no-interaction'], array_intersect(self::COMPOSER['require'], $selected)],
            [['composer', 'require', '--dev', '--no-interaction'], array_intersect(self::COMPOSER['require-dev'], $selected)],
            [['npm', 'install', '--save-dev'], $npm],
        ];

        foreach ($commands as [$prefix, $names]) {
            if ($names === []) {
                continue;
            }

            $override = $prefix[0] === 'npm' && in_array(self::TYPOGRAPHY, $names, true)
                ? $this->addTypographyOverride()
                : null;

            try {
                $result = Process::path($this->directory)->forever()->run(
                    [...$prefix, ...array_values($names)],
                    fn (string $type, string $chunk) => $output($chunk),
                );

                if ($result->failed()) {
                    throw new RuntimeException($prefix[0].' failed while installing '.implode(', ', $names).'. Review its output above.');
                }
            } catch (Throwable $exception) {
                $path = $this->directory.'/package.json';

                if ($override !== null && ! is_link($path) && File::isFile($path) && File::get($path) === $override[1]) {
                    ProjectFile::replace($path, $override[0]);
                }

                throw $exception;
            }
        }
    }

    /** @return array{string, string}|null */
    private function addTypographyOverride(): ?array
    {
        $path = $this->directory.'/package.json';

        if (is_link($path) || ! File::isFile($path)) {
            throw new RuntimeException('A regular package.json is required to add the Typography override.');
        }

        $original = File::get($path);
        $manifest = json_decode($original);

        if (! $manifest instanceof stdClass) {
            throw new RuntimeException('package.json must contain a JSON object.');
        }

        $overrides = $manifest->overrides ?? new stdClass;

        if (! $overrides instanceof stdClass) {
            throw new RuntimeException('package.json overrides must contain a JSON object.');
        }

        $typography = $overrides->{self::TYPOGRAPHY} ?? new stdClass;

        if (is_string($typography)) {
            $typography = (object) ['.' => $typography];
        }

        if (! $typography instanceof stdClass) {
            throw new RuntimeException('The existing Typography override could not be merged.');
        }

        if (property_exists($typography, self::TYPOGRAPHY_PARSER)) {
            return null;
        }

        $typography->{self::TYPOGRAPHY_PARSER} = self::TYPOGRAPHY_PARSER_VERSION;
        $overrides->{self::TYPOGRAPHY} = $typography;
        $manifest->overrides = $overrides;
        $updated = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
        ProjectFile::replace($path, $updated);

        return [$original, $updated];
    }

    private function status(bool $declared, bool $resolved): string
    {
        if ($declared) {
            return 'Declared';
        }

        return $resolved ? 'Transitive' : 'Missing';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJson(string $name): ?array
    {
        $path = $this->directory.'/'.$name;

        if (! File::exists($path)) {
            return null;
        }

        try {
            $data = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Unable to read '.$name.': '.$exception->getMessage(), previous: $exception);
        }

        if (! is_array($data)) {
            throw new RuntimeException($name.' must contain a JSON object.');
        }

        return $data;
    }
}
