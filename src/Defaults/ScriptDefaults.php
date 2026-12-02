<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Defaults;

use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;
use stdClass;

final class ScriptDefaults
{
    /** @param array<string, string|list<string>> $defaults */
    public function __construct(private readonly string $path, private readonly array $defaults) {}

    /**
     * @return list<array{string, string, string, string}>
     */
    public function reviewScripts(string $original): array
    {
        $scripts = $this->manifest($original)->scripts ?? new stdClass;
        $rows = [];

        foreach ($this->defaults as $name => $proposed) {
            $current = $scripts->{$name} ?? null;
            $commands = is_string($proposed) ? [$proposed] : $proposed;
            $status = ! property_exists($scripts, $name) ? 'Missing'
                : ((is_string($current) ? [$current] : $current) === $commands ? 'Matches default' : 'Conflict');
            $rows[] = [
                $name,
                $status,
                $status === 'Missing' ? '—' : json_encode($current, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                is_string($proposed) ? $proposed : json_encode($proposed, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ];
        }

        return $rows;
    }

    public function applyScripts(string $original): void
    {
        $path = $this->path;

        if (is_link($path) || ! File::isFile($path) || File::get($path) !== $original) {
            throw new RuntimeException('The script manifest changed during review or is not a regular file. Run the check again.');
        }

        $manifest = $this->manifest($original);
        $manifest->scripts ??= new stdClass;

        foreach ($this->defaults as $name => $value) {
            if (! property_exists($manifest->scripts, $name)) {
                $manifest->scripts->{$name} = $value;
            }
        }

        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        ProjectFile::replace($path, $json."\n");
    }

    private function manifest(string $original): stdClass
    {
        try {
            $manifest = json_decode($original, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Unable to read the script manifest: '.$exception->getMessage(), previous: $exception);
        }

        if (! $manifest instanceof stdClass || (property_exists($manifest, 'scripts') && ! $manifest->scripts instanceof stdClass)) {
            throw new RuntimeException('The script manifest and its scripts section must contain JSON objects.');
        }

        return $manifest;
    }
}
