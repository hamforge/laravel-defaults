<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->originalBasePath = base_path();
    $this->defaultsDirectory = sys_get_temp_dir().'/hamforge-defaults-'.bin2hex(random_bytes(8));
    File::makeDirectory($this->defaultsDirectory);
    $this->app->setBasePath($this->defaultsDirectory);
});

afterEach(function () {
    if (isset($this->defaultsDirectory)) {
        $this->app->setBasePath($this->originalBasePath);
        File::deleteDirectory($this->defaultsDirectory);
    }
});

it('creates a missing ignore file and proposes no changes on its next run', function () {
    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'yes')
        ->assertSuccessful();

    $expected = File::get(base_path('.gitignore'));
    expect($expected)
        ->toContain("*.pem\n", "/node_modules\n", "/.vscode\n", "/.mcp.json\n", "junie/\n")
        ->not->toContain("/.ai\n", "/.agents\n", "/.github/skills\n");

    $this->artisan('hamforge:defaults')
        ->expectsOutputToContain('No .gitignore changes proposed.')
        ->assertSuccessful();

    expect(File::get(base_path('.gitignore')))->toBe($expected);
});

it('preserves existing rules, comments, line endings, and explicit exceptions', function () {
    $original = "# Local rules\r\n/vendor\r\nAGENTS.md\r\n/boost.json\r\n!/boost.json";
    $path = base_path('.gitignore');
    File::put($path, $original);

    $this->artisan('hamforge:defaults')
        ->expectsOutputToContain('Explicit exception')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'yes')
        ->assertSuccessful();

    $updated = File::get($path);
    expect($updated)
        ->toStartWith($original."\r\n\r\n")
        ->toContain("# Hamforge defaults: AI tooling\r\n/.mcp.json\r\n/CLAUDE.md\r\n")
        ->not->toContain("\r\n/AGENTS.md\r\n");
    expect(substr_count($updated, "\r\n/vendor\r\n"))->toBe(1)
        ->and(substr_count($updated, "\r\n/boost.json\r\n"))->toBe(1)
        ->and(str_replace("\r\n", '', $updated))->not->toContain("\n");
});

it('leaves an existing ignore file intact when the changes are declined', function () {
    $path = base_path('.gitignore');
    File::put($path, "/vendor\n");

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->assertSuccessful();

    expect(File::get($path))->toBe("/vendor\n");
});

it('previews proposals without writing in non-interactive mode', function () {
    $this->artisan('hamforge:defaults', ['--no-interaction' => true])
        ->expectsOutputToContain('/.mcp.json')
        ->expectsOutputToContain('/node_modules')
        ->expectsOutputToContain('Editors and operating systems')
        ->expectsOutputToContain('Proposed')
        ->assertSuccessful();

    expect(File::exists(base_path('.gitignore')))->toBeFalse();
});

it('refuses to replace a symlink', function () {
    $target = base_path('target');
    File::put($target, "/vendor\n");
    symlink($target, base_path('.gitignore'));

    $this->artisan('hamforge:defaults')
        ->expectsOutputToContain('.gitignore must be a regular file.')
        ->assertFailed();

    expect(File::get($target))->toBe("/vendor\n");
});
