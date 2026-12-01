<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Defaults;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

final class ConfigDefault
{
    public function __construct(
        private readonly string $directory,
        private readonly string $template,
        public readonly string $filename,
    ) {}

    public function configStatus(): string
    {
        $path = $this->directory.'/'.$this->filename;

        if (! File::exists($path) && ! is_link($path)) {
            return 'Missing';
        }

        return File::isFile($path) && $this->matches(File::get($path), File::get($this->templatePath()))
            ? 'Matches default'
            : 'Custom';
    }

    public function configPreview(string $status): string
    {
        if ($status === 'Missing') {
            return File::get($this->templatePath());
        }

        $path = $this->directory.'/'.$this->filename;

        if (File::isFile($path)) {
            $diff = Process::path($this->directory)->run([
                'git', 'diff', '--no-index', '--no-color', '--no-ext-diff', '--no-textconv', '--', $path, $this->templatePath(),
            ]);

            if ($diff->exitCode() === 1 && $diff->output() !== '') {
                return $diff->output();
            }

            return "Current {$this->filename}\n".File::get($path)."\nShared {$this->template}\n".File::get($this->templatePath());
        }

        return "Shared {$this->template}\n".File::get($this->templatePath());
    }

    public function createConfig(): void
    {
        $path = $this->directory.'/'.$this->filename;
        $template = File::get($this->templatePath());
        $file = @fopen($path, 'xb');

        if ($file === false) {
            throw new RuntimeException('Could not create '.$this->filename.'. Run the check again to review the current file.');
        }

        try {
            if (fwrite($file, $template) !== strlen($template)) {
                throw new RuntimeException('Could not write the complete config.');
            }
        } finally {
            fclose($file);
        }
    }

    private function templatePath(): string
    {
        return __DIR__.'/../../resources/defaults/'.$this->template;
    }

    private function matches(string $current, string $default): bool
    {
        if (in_array($this->template, ['pint.json', '.prettierrc'], true)) {
            return json_decode($current) == json_decode($default);
        }

        return trim(str_replace("\r\n", "\n", $current)) === trim($default);
    }
}
