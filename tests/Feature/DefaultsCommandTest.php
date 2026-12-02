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

    expect(fileperms(base_path('.gitignore')) & 0111)->toBe(0);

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
    chmod($path, 0640);

    $this->artisan('hamforge:defaults')
        ->expectsOutputToContain('Explicit exception')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'yes')
        ->assertSuccessful();

    clearstatcache(true, $path);
    expect(fileperms($path) & 0777)->toBe(0640);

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
    $commands = [];
    Process::fake(function (PendingProcess $process) use (&$commands) {
        expect($process->path)->toBe(base_path());
        $commands[] = $process->command;

        return Process::result();
    });
    File::put(base_path('composer.json'), '{}');
    File::put(base_path('package.json'), '{}');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['aws/aws-sdk-php', 'larastan/larastan', 'eslint'])
        ->expectsConfirmation('Install the selected packages?', 'yes')
        ->expectsOutputToContain('Installed the selected packages.')
        ->assertSuccessful();

    expect($commands)->toBe([
        ['composer', 'require', '--no-interaction', 'aws/aws-sdk-php'],
        ['composer', 'require', '--dev', '--no-interaction', 'larastan/larastan'],
        ['npm', 'install', '--save-dev', 'eslint'],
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
    Process::fake(['*pint*--help*' => Process::result(output: '  --blade  Format Blade files'), '*' => Process::result()]);

    foreach (['prettier', 'prettier-plugin-blade', 'prettier-plugin-tailwindcss'] as $dependency) {
        $path = base_path('node_modules/'.$dependency.'/package.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, '{}');
    }

    File::ensureDirectoryExists(base_path('vendor/bin'));
    File::put(base_path('vendor/bin/pint'), '');
    File::put(base_path('vendor/bin/rector'), '');
    File::put(base_path('composer.json'), '{"scripts":{"test":["@php artisan test"]},"require-dev":{"laravel/pint":"^1.27"}}');
    File::put(base_path('package.json'), '{"scripts":{"lint":"prettier --write resources"}}');
    chmod(base_path('composer.json'), 0644);

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->expectsConfirmation('Create pint.json?', 'yes')
        ->expectsConfirmation('Add missing Composer workflow scripts to composer.json?', 'yes')
        ->assertSuccessful();

    $config = File::get(base_path('pint.json'));
    expect(json_decode($config, true))
        ->toHaveKey('preset', 'laravel')
        ->not->toHaveKey('notPath');

    clearstatcache(true, base_path('composer.json'));
    expect(fileperms(base_path('composer.json')) & 0777)->toBe(0644);

    $manifest = File::get(base_path('composer.json'));
    expect(json_decode($manifest, true)['scripts'])->toBe([
        'test' => ['@php artisan test'],
        'lint' => ['npm run lint', 'rector', 'pint --parallel --blade'],
    ]);

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->assertSuccessful();

    expect(File::get(base_path('pint.json')))->toBe($config)
        ->and(File::get(base_path('composer.json')))->toBe($manifest);
});

it('previews a custom Pint config and conflicting script and fills only the missing script on apply', function () {
    Process::fake(['*pint*--help*' => Process::result(output: '  --blade  Format Blade files'), '*' => Process::result()]);

    foreach (['prettier', 'prettier-plugin-blade', 'prettier-plugin-tailwindcss'] as $dependency) {
        $path = base_path('node_modules/'.$dependency.'/package.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, '{}');
    }

    File::ensureDirectoryExists(base_path('vendor/bin'));
    File::put(base_path('vendor/bin/pint'), '');
    File::put(base_path('vendor/bin/rector'), '');
    $config = '{"preset":"psr12"}';
    $original = '{"scripts":{"lint":["npm run lint","pint --dirty"],"test":"@lint"}}';
    File::put(base_path('pint.json'), $config);
    File::put(base_path('composer.json'), $original);
    File::put(base_path('package.json'), '{"scripts":{"lint":"prettier --write resources","test":"node --test"}}');

    expect(Artisan::call('hamforge:defaults', ['--no-interaction' => true]))->toBe(0);
    expect(Artisan::output())
        ->toContain('Custom', 'psr12', 'Conflict', 'npm run lint', 'pint --parallel --blade');
    expect(File::get(base_path('pint.json')))->toBe($config)
        ->and(File::get(base_path('composer.json')))->toBe($original);

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->expectsConfirmation('Add missing Composer workflow scripts to composer.json?', 'yes')
        ->assertSuccessful();

    expect(File::get(base_path('pint.json')))->toBe($config)
        ->and(json_decode(File::get(base_path('composer.json')), true)['scripts'])->toBe([
            'lint' => ['npm run lint', 'pint --dirty'],
            'test' => '@lint',
            'test:lint' => ['npm run test', 'pint --parallel --blade --test', 'rector --dry-run'],
        ]);
});

it('does not offer Pint scripts when the executable is missing', function () {
    File::put(base_path('composer.json'), '{"require-dev":{"laravel/pint":"^1.27"}}');

    expect(Artisan::call('hamforge:defaults', ['--no-interaction' => true]))->toBe(0);
    expect(Artisan::output())->not->toContain('lint:check');
    expect(File::exists(base_path('pint.json')))->toBeFalse();
});

it('applies the remaining PHP and frontend tool defaults using the Forge Composer workflow', function () {
    Process::fake(['*pint*--help*' => Process::result(output: '  --blade  Format Blade files')]);

    foreach ([
        'vendor/bin/pint', 'vendor/bin/phpstan', 'vendor/larastan/larastan/extension.neon',
        'vendor/bin/rector', 'vendor/driftingly/rector-laravel/composer.json',
        'vendor/bin/pest', 'vendor/pestphp/pest-plugin-type-coverage/composer.json',
        'node_modules/.bin/eslint', 'node_modules/@eslint/js/package.json',
        'node_modules/globals/package.json', 'node_modules/eslint-config-prettier/package.json',
        'node_modules/.bin/prettier', 'node_modules/prettier/package.json',
        'node_modules/prettier-plugin-blade/package.json', 'node_modules/prettier-plugin-tailwindcss/package.json',
    ] as $dependency) {
        $path = base_path($dependency);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, '');
    }

    File::put(base_path('composer.json'), '{}');
    File::ensureDirectoryExists(base_path('tests/Browser'));
    File::put(base_path('package.json'), '{"scripts":{"test":"node --test"}}');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->expectsConfirmation('Create pint.json?', 'yes')
        ->expectsConfirmation('Create phpstan.neon?', 'yes')
        ->expectsConfirmation('Create rector.php?', 'yes')
        ->expectsConfirmation('Create eslint.config.mjs?', 'yes')
        ->expectsConfirmation('Add missing ESLint scripts to package.json?', 'yes')
        ->expectsConfirmation('Create .prettierrc?', 'yes')
        ->expectsConfirmation('Create .prettierignore?', 'yes')
        ->expectsConfirmation('Add missing Prettier scripts to package.json?', 'yes')
        ->expectsConfirmation('Add missing Composer workflow scripts to composer.json?', 'yes')
        ->assertSuccessful();

    foreach (['phpstan.neon', 'rector.php', 'eslint.config.mjs', '.prettierrc', '.prettierignore'] as $config) {
        expect(File::isFile(base_path($config)))->toBeTrue();
    }

    expect(json_decode(File::get(base_path('composer.json')), true)['scripts'])
        ->toBe([
            'lint' => ['npm run lint', 'rector', 'pint --parallel --blade'],
            'test:type-coverage' => ['@putenv XDEBUG_MODE=off', 'pest --type-coverage --min=100 --memory-limit=512M'],
            'test:lint' => ['npm run test', 'pint --parallel --blade --test', 'rector --dry-run'],
            'test:unit' => ['@putenv XDEBUG_MODE=off', 'pest --parallel --exactly=100.0 --testsuite=Unit,Feature'],
            'test:types' => 'phpstan --memory-limit=512M',
            'test:types:max' => 'phpstan --level=max --memory-limit=512M',
            'test' => ['@test:type-coverage', '@test:unit', '@test:lint', '@test:types'],
            'test:browser' => ['@putenv XDEBUG_MODE=off', 'pest tests/Browser'],
        ]);

    $npm = json_decode(File::get(base_path('package.json')), true)['scripts'];
    expect($npm['test'])->toBe('node --test')
        ->and($npm['test:scripts'])->toStartWith('eslint ')
        ->and($npm['lint'])->toStartWith('prettier --write ')
        ->and($npm['test:web'])->toStartWith('prettier --check ');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->assertSuccessful();
});

it('recognizes alternate Larastan and embedded Prettier configs without creating competing files', function () {
    foreach ([
        'vendor/bin/phpstan', 'vendor/larastan/larastan/extension.neon',
        'node_modules/.bin/prettier', 'node_modules/prettier-plugin-tailwindcss/package.json',
    ] as $dependency) {
        $path = base_path($dependency);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, '');
    }

    File::put(base_path('composer.json'), '{}');
    File::put(base_path('phpstan.neon.dist'), "parameters:\n    level: 5\n");
    File::put(base_path('package.json'), '{"prettier":{"semi":true}}');

    expect(Artisan::call('hamforge:defaults', ['--no-interaction' => true]))->toBe(0);
    expect(Artisan::output())->toContain('phpstan.neon.dist', 'level: 5', 'package.json#prettier');

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', [])
        ->expectsConfirmation('Create .prettierignore?', 'yes')
        ->expectsConfirmation('Add missing Prettier scripts to package.json?', 'yes')
        ->expectsConfirmation('Add missing Composer workflow scripts to composer.json?', 'yes')
        ->assertSuccessful();

    expect(File::exists(base_path('phpstan.neon')))->toBeFalse()
        ->and(File::exists(base_path('.prettierrc')))->toBeFalse()
        ->and(json_decode(File::get(base_path('package.json')), true)['prettier'])->toBe(['semi' => true]);
});

it('keeps the Pint config available but skips Blade scripts without their prerequisites', function (bool $hasPlugins) {
    Process::fake(['*pint*--help*' => Process::result(output: '  --parallel  Run in parallel')]);
    File::ensureDirectoryExists(base_path('vendor/bin'));
    File::put(base_path('vendor/bin/pint'), '');
    File::put(base_path('vendor/bin/rector'), '');
    File::put(base_path('package.json'), '{"scripts":{"lint":"prettier --write resources","test":"node --test"}}');
    File::put(base_path('composer.json'), '{"require-dev":{"laravel/pint":"^1.27"}}');

    if ($hasPlugins) {
        foreach (['prettier', 'prettier-plugin-blade', 'prettier-plugin-tailwindcss'] as $dependency) {
            $path = base_path('node_modules/'.$dependency.'/package.json');
            File::ensureDirectoryExists(dirname($path));
            File::put($path, '{}');
        }
    }

    expect(Artisan::call('hamforge:defaults', ['--no-interaction' => true]))->toBe(0);
    expect(Artisan::output())
        ->toContain('pint.json')
        ->not->toContain('test:lint', 'pint --parallel --blade');
})->with([false, true]);

it('adds the scoped Typography override before npm resolves the install', function () {
    $path = base_path('package.json');
    File::put($path, '{"overrides":{"eslint":{"minimatch":"11.0.1"},"@tailwindcss/typography":{".":"^0.5.20"}}}');
    chmod($path, 0640);
    Process::fake(function (PendingProcess $process) use ($path) {
        clearstatcache(true, $path);
        expect(fileperms($path) & 0777)->toBe(0640);
        expect($process->command)->toBe(['npm', 'install', '--save-dev', '@tailwindcss/typography']);
        expect(json_decode(File::get($path), true)['overrides'])->toBe([
            'eslint' => ['minimatch' => '11.0.1'],
            '@tailwindcss/typography' => ['.' => '^0.5.20', 'postcss-selector-parser' => '6.1.5'],
        ]);

        return Process::result();
    });

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['@tailwindcss/typography'])
        ->expectsConfirmation('Install the selected packages?', 'yes')
        ->assertSuccessful();

    Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['npm', 'install', '--save-dev', '@tailwindcss/typography']);
});

it('preserves an existing scoped Typography parser override', function () {
    Process::fake();
    $path = base_path('package.json');
    $original = '{"overrides":{"@tailwindcss/typography":{"postcss-selector-parser":"^6.1.5"}}}';
    File::put($path, $original);

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['@tailwindcss/typography'])
        ->expectsConfirmation('Install the selected packages?', 'yes')
        ->assertSuccessful();

    expect(File::get($path))->toBe($original);
});

it('restores the original manifest when npm fails without changing it', function () {
    Process::fake(['*npm*' => Process::result(exitCode: 1)]);
    $path = base_path('package.json');
    $original = '{"name":"example"}';
    File::put($path, $original);

    $this->artisan('hamforge:defaults')
        ->expectsConfirmation('Add the proposed .gitignore rules?', 'no')
        ->expectsQuestion('Which packages would you like to add?', ['@tailwindcss/typography'])
        ->expectsConfirmation('Install the selected packages?', 'yes')
        ->expectsOutputToContain('npm failed while installing @tailwindcss/typography')
        ->assertFailed();

    expect(File::get($path))->toBe($original);
});
