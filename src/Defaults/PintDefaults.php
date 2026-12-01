<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Defaults;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use JsonException;
use RuntimeException;
use stdClass;

final class PintDefaults
{
    private const array SCRIPTS = [
        'lint' => 'pint --parallel',
        'lint:check' => 'pint --parallel --test',
    ];

    private const string TEMPLATE = __DIR__.'/../../resources/defaults/pint.json';

    public function __construct(private readonly string $directory) {}

    public function available(): bool
    {
        return File::isFile($this->directory.'/composer.json')
            && File::isFile($this->directory.'/vendor/bin/pint');
    }

    public function configStatus(): string
    {
        $path = $this->directory.'/pint.json';

        if (! File::exists($path) && ! is_link($path)) {
            return 'Missing';
        }

        return File::isFile($path) && json_decode(File::get($path)) == json_decode(File::get(self::TEMPLATE))
            ? 'Matches default'
            : 'Custom';
    }

    public function configPreview(string $status): string
    {
        if ($status === 'Missing') {
            return File::get(self::TEMPLATE);
        }

        $path = $this->directory.'/pint.json';

        if (File::isFile($path)) {
            $diff = Process::path($this->directory)->run([
                'git', 'diff', '--no-index', '--no-color', '--no-ext-diff', '--no-textconv', '--', $path, self::TEMPLATE,
            ]);

            if ($diff->exitCode() === 1 && $diff->output() !== '') {
                return $diff->output();
            }

            return "Current pint.json\n".File::get($path)."\nShared pint.json\n".File::get(self::TEMPLATE);
        }

        return "Shared pint.json\n".File::get(self::TEMPLATE);
    }

    public function createConfig(): void
    {
        $path = $this->directory.'/pint.json';
        $template = File::get(self::TEMPLATE);
        $file = @fopen($path, 'xb');

        if ($file === false) {
            throw new RuntimeException('Could not create pint.json. Run the check again to review the current file.');
        }

        try {
            if (fwrite($file, $template) !== strlen($template)) {
                throw new RuntimeException('Could not write the complete Pint config.');
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * @return list<array{string, string, string, string}>
     */
    public function reviewScripts(string $original): array
    {
        $scripts = $this->manifest($original)->scripts ?? new stdClass;
        $rows = [];

        foreach (self::SCRIPTS as $name => $proposed) {
            $current = $scripts->{$name} ?? null;
            $status = ! property_exists($scripts, $name) ? 'Missing'
                : (in_array($current, [$proposed, [$proposed]], true) ? 'Matches default' : 'Conflict');
            $rows[] = [
                $name,
                $status,
                $status === 'Missing' ? '—' : json_encode($current, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                $proposed,
            ];
        }

        return $rows;
    }

    public function applyScripts(string $original): void
    {
        $path = $this->directory.'/composer.json';

        if (is_link($path) || ! File::isFile($path) || File::get($path) !== $original) {
            throw new RuntimeException('composer.json changed during review or is not a regular file. Run the check again.');
        }

        $manifest = $this->manifest($original);
        $manifest->scripts ??= new stdClass;

        foreach (self::SCRIPTS as $name => $value) {
            if (! property_exists($manifest->scripts, $name)) {
                $manifest->scripts->{$name} = $value;
            }
        }

        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        File::replace($path, $json."\n");
    }

    private function manifest(string $original): stdClass
    {
        try {
            $manifest = json_decode($original, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Unable to read composer.json: '.$exception->getMessage(), previous: $exception);
        }

        if (! $manifest instanceof stdClass || (property_exists($manifest, 'scripts') && ! $manifest->scripts instanceof stdClass)) {
            throw new RuntimeException('composer.json and its scripts section must contain JSON objects.');
        }

        return $manifest;
    }
}
