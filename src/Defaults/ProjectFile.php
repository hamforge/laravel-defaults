<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Defaults;

use Illuminate\Support\Facades\File;
use RuntimeException;

final class ProjectFile
{
    public static function replace(string $path, string $contents): void
    {
        clearstatcache(true, $path);
        $mode = is_file($path) ? fileperms($path) : 0666 & ~umask();

        if ($mode === false) {
            throw new RuntimeException('Unable to read file permissions for '.$path.'.');
        }

        File::replace($path, $contents, $mode & 0777);
    }
}
