<?php

declare(strict_types=1);

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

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

it('reports declared, transitive, and missing catalog packages without installing in preview mode', function () {
    Process::fake();
    File::put(base_path('composer.json'), '{"require":{"filament/filament":"^5.0"}}');
    File::put(base_path('composer.lock'), '{"packages":[{"name":"livewire/livewire"}]}');
    File::put(base_path('package.json'), '{}');

    expect(Artisan::call('hamforge:defaults', ['--no-interaction' => true]))->toBe(0);
    expect(Artisan::output())
        ->toMatch('/aws\/aws-sdk-php\s+\| Missing/')
        ->toMatch('/filament\/filament\s+\| Declared/')
        ->toMatch('/livewire\/livewire\s+\| Transitive/')
        ->toMatch('/eslint\s+\| Missing/')
        ->not->toContain('axios');

    Process::assertNothingRan();
});

it('installs selected packages in their correct scopes after confirmation', function () {
    Process::fake();
    File::put(base_path('composer.json'), '{}');
    File::put(base_path('package.json'), '{}');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['aws/aws-sdk-php', 'larastan/larastan', 'eslint'])
        ->expectsConfirmation('Install the selected packages?', 'yes')
        ->expectsOutputToContain('Installed the selected packages.')
        ->assertSuccessful();

    Process::assertRanInOrder([
        fn (PendingProcess $process): bool => $process->path === base_path()
            && $process->command === ['composer', 'require', '--no-interaction', 'aws/aws-sdk-php'],
        fn (PendingProcess $process): bool => $process->command === ['composer', 'require', '--dev', '--no-interaction', 'larastan/larastan'],
        fn (PendingProcess $process): bool => $process->command === ['npm', 'install', '--save-dev', 'eslint'],
    ]);
});

it('does not install selected packages when confirmation is declined', function () {
    Process::fake();
    File::put(base_path('composer.json'), '{}');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['aws/aws-sdk-php'])
        ->expectsConfirmation('Install the selected packages?', 'no')
        ->assertSuccessful();

    Process::assertNothingRan();
});

it('reports install failure and stops before running later package managers', function () {
    Process::fake(['*composer*' => Process::result(errorOutput: 'Conflict', exitCode: 1)]);
    File::put(base_path('composer.json'), '{}');
    File::put(base_path('package.json'), '{}');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['aws/aws-sdk-php', 'eslint'])
        ->expectsConfirmation('Install the selected packages?', 'yes')
        ->expectsOutputToContain('composer failed while installing aws/aws-sdk-php')
        ->assertFailed();

    Process::assertDidntRun(fn (PendingProcess $process): bool => $process->command === ['npm', 'install', '--save-dev', 'eslint']);
});

it('keeps npm from writing a second lockfile in a project using a different manager', function () {
    Process::fake();
    File::put(base_path('package.json'), '{}');
    File::put(base_path('bun.lock'), '');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['eslint'])
        ->expectsConfirmation('Install the selected packages?', 'yes')
        ->expectsOutputToContain('npm installation was skipped.')
        ->assertFailed();

    Process::assertNothingRan();
});

it('creates the shared Pint config and adds missing scripts without changing the existing test command', function () {
    File::ensureDirectoryExists(base_path('vendor/bin'));
    File::put(base_path('vendor/bin/pint'), '');
    File::put(base_path('composer.json'), '{"scripts":{"test":["@php artisan test"]},"require-dev":{"laravel/pint":"^1.27"}}');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->expectsConfirmation('Create pint.json?', 'yes')
        ->expectsConfirmation('Add missing Pint scripts to composer.json?', 'yes')
        ->assertSuccessful();

    $config = File::get(base_path('pint.json'));
    expect(json_decode($config, true))
        ->toHaveKey('preset', 'laravel')
        ->not->toHaveKey('notPath');

    $manifest = File::get(base_path('composer.json'));
    expect(json_decode($manifest, true)['scripts'])->toBe([
        'test' => ['@php artisan test'],
        'lint' => 'pint --parallel',
        'lint:check' => 'pint --parallel --test',
    ]);

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->assertSuccessful();

    expect(File::get(base_path('pint.json')))->toBe($config)
        ->and(File::get(base_path('composer.json')))->toBe($manifest);
});

it('previews a custom Pint config and conflicting script and fills only the missing script on apply', function () {
    File::ensureDirectoryExists(base_path('vendor/bin'));
    File::put(base_path('vendor/bin/pint'), '');
    $config = '{"preset":"psr12"}';
    $original = '{"scripts":{"lint":["npm run lint","pint --dirty"],"test":"@lint"}}';
    File::put(base_path('pint.json'), $config);
    File::put(base_path('composer.json'), $original);

    expect(Artisan::call('hamforge:defaults', ['--no-interaction' => true]))->toBe(0);
    expect(Artisan::output())
        ->toContain('Custom', 'psr12', 'Conflict', 'npm run lint', 'pint --parallel');
    expect(File::get(base_path('pint.json')))->toBe($config)
        ->and(File::get(base_path('composer.json')))->toBe($original);

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->expectsConfirmation('Add missing Pint scripts to composer.json?', 'yes')
        ->assertSuccessful();

    expect(File::get(base_path('pint.json')))->toBe($config)
        ->and(json_decode(File::get(base_path('composer.json')), true)['scripts'])->toBe([
            'lint' => ['npm run lint', 'pint --dirty'],
            'test' => '@lint',
            'lint:check' => 'pint --parallel --test',
        ]);
});

it('does not offer Pint scripts when the executable is missing', function () {
    File::put(base_path('composer.json'), '{"require-dev":{"laravel/pint":"^1.27"}}');

    expect(Artisan::call('hamforge:defaults', ['--no-interaction' => true]))->toBe(0);
    expect(Artisan::output())->not->toContain('lint:check');
    expect(File::exists(base_path('pint.json')))->toBeFalse();
});
