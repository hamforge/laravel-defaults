<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Defaults;

use Illuminate\Support\Facades\File;
use RuntimeException;

final class GitignoreDefaults
{
    private const array RULES = [
        'Local and sensitive files' => [
            '*.log', '*.pem', '.env', '.env.backup', '.env.production', '/auth.json',
            '/storage/*.key', 'Homestead.json', 'Homestead.yaml',
        ],
        'Dependencies and generated files' => [
            '/node_modules', '/public/build', '/public/hot', '/public/storage',
            '/storage/pail', '/storage/debugbar', '/storage/logs', '/vendor',
            '/.phpunit.cache', '.phpunit.result.cache',
        ],
        'Editors and operating systems' => [
            '.DS_Store', 'Thumbs.db', '.phpactor.json', '/.fleet', '/.idea',
            '/.nova', '/.vscode', '/.zed',
        ],
        'AI tooling' => [
            '/.mcp.json', '/AGENTS.md', '/boost.json', '/CLAUDE.md', '/.codex', '/.claude', 'junie/',
        ],
    ];

    public function __construct(private readonly string $path) {}

    public function read(): ?string
    {
        clearstatcache(true, $this->path);

        if (is_link($this->path) || (file_exists($this->path) && ! is_file($this->path))) {
            throw new RuntimeException('.gitignore must be a regular file.');
        }

        return is_file($this->path) ? File::get($this->path) : null;
    }

    /**
     * @return list<array{group: string, rule: string, status: string}>
     */
    public function review(?string $original): array
    {
        $existing = explode("\n", $original ?? '');
        $rows = [];

        foreach (self::RULES as $group => $entries) {
            foreach ($entries as $entry) {
                $rows[] = ['group' => $group, 'rule' => $entry, 'status' => $this->status($entry, $existing)];
            }
        }

        return $rows;
    }

    /**
     * @param  list<array{group: string, rule: string, status: string}>  $review
     */
    public function apply(?string $original, array $review): void
    {
        if ($this->read() !== $original) {
            throw new RuntimeException('.gitignore changed during review. Run the command again.');
        }

        $contents = $original ?? '';
        $newline = str_contains($contents, "\r\n") ? "\r\n" : "\n";
        $groups = [];

        foreach ($review as $row) {
            if ($row['status'] === 'Proposed') {
                $groups[$row['group']][] = $row['rule'];
            }
        }

        foreach ($groups as $group => $rules) {
            if ($contents !== '') {
                $contents .= str_ends_with($contents, "\n") ? $newline : $newline.$newline;
            }

            $contents .= '# Hamforge defaults: '.$group.$newline.implode($newline, $rules).$newline;
        }

        ProjectFile::replace($this->path, $contents);
    }

    /**
     * @param  list<string>  $existing
     */
    private function status(string $entry, array $existing): string
    {
        $status = 'Proposed';

        foreach ($existing as $rule) {
            $rule = rtrim($rule, " \r");
            $negated = str_starts_with($rule, '!');
            $pattern = $negated ? substr($rule, 1) : $rule;

            // An unanchored rule also covers the equivalent root-level entry.
            if ($pattern === $entry || (str_starts_with($entry, '/') && $pattern === substr($entry, 1))) {
                $status = $negated ? 'Explicit exception' : 'Present';
            }
        }

        return $status;
    }
}
