<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use LaravelDefaults\LaravelDefaults\Defaults\ConfigDefault;
use LaravelDefaults\LaravelDefaults\Defaults\GitignoreDefaults;
use LaravelDefaults\LaravelDefaults\Defaults\PackageDefaults;
use LaravelDefaults\LaravelDefaults\Defaults\ScriptDefaults;
use LaravelDefaults\LaravelDefaults\Defaults\ToolDefaults;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\outro;

class LaravelDefaultsCommand extends Command
{
    protected $signature = 'hamforge:defaults';

    protected $description = 'Review and apply Hamforge defaults for this Laravel project';

    public function handle(): int
    {
        intro('Hamforge Defaults');

        try {
            $this->reviewGitignore();
            $this->reviewPackages();
            $this->reviewTools();

            if (ToolDefaults::projectHas('composer.json')) {
                $this->reviewScripts('Composer workflow', 'composer.json', ToolDefaults::composerScripts());
            }
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function reviewGitignore(): void
    {
        $gitignore = new GitignoreDefaults(base_path('.gitignore'));
        $original = $gitignore->read();
        $review = $gitignore->review($original);

        $this->table(['Category', '.gitignore rule', 'Status'], $review);

        if (! in_array('Proposed', array_column($review, 'status'), true)) {
            outro('No .gitignore changes proposed.');

            return;
        }

        if (! $this->input->isInteractive() || ! confirm('Add the proposed .gitignore rules?', default: false)) {
            outro('No files changed.');

            return;
        }

        $gitignore->apply($original, $review);
        outro('Updated .gitignore.');
    }

    private function reviewPackages(): void
    {
        $packages = new PackageDefaults(base_path());
        $review = $packages->review();

        if ($review === []) {
            return;
        }

        $this->table(['Package scope', 'Package', 'Status'], $review);

        if (! $this->input->isInteractive()) {
            return;
        }

        $choices = [];

        foreach ($review as $row) {
            if ($row['status'] !== 'Declared') {
                $choices[$row['name']] = $row['name'].' ('.$row['scope'].', '.strtolower($row['status']).')';
            }
        }

        if ($choices === []) {
            return;
        }

        $selected = array_values(array_intersect(array_keys($choices), multiselect('Which packages would you like to add?', $choices)));

        if ($selected === []) {
            return;
        }

        if (in_array(PackageDefaults::TYPOGRAPHY, $selected, true)) {
            $this->components->info('Typography will add a scoped postcss-selector-parser override if the project has none.');
        }

        if (! confirm('Install the selected packages?', default: false)) {
            return;
        }

        $packages->install(
            $selected,
            fn (string $chunk) => $this->output->write($chunk, options: OutputInterface::OUTPUT_RAW),
        );

        outro('Installed the selected packages.');
    }

    private function reviewTools(): void
    {
        foreach (ToolDefaults::CATALOG as $name => $tool) {
            $required = [$tool['manifest'], ...$tool['requires']];

            if (array_filter($required, ToolDefaults::projectHas(...)) !== $required) {
                continue;
            }

            $this->components->info($name);
            $path = base_path($tool['manifest']);
            $original = File::get($path);

            foreach ($tool['configs'] as $template => $alternatives) {
                if ($template === '.prettierrc' && isset(json_decode($original)->prettier)) {
                    $this->table(['Configuration', 'Status'], [['package.json#prettier', 'Custom']]);

                    continue;
                }

                $this->reviewConfig($template, $alternatives);
            }

            $this->reviewScripts($name, $tool['manifest'], $tool['scripts']);
        }
    }

    /** @param array<string, string|list<string>> $defaults */
    private function reviewScripts(string $name, string $manifest, array $defaults): void
    {
        if ($defaults === []) {
            return;
        }

        $path = base_path($manifest);
        $original = File::get($path);
        $scripts = new ScriptDefaults($path, $defaults);
        $review = $scripts->reviewScripts($original);
        $this->table(
            [$manifest === 'composer.json' ? 'Composer script' : 'npm script', 'Status', 'Current', 'Default'],
            $review,
        );

        $question = 'Add missing '.$name.' scripts to '.$manifest.'?';

        if (in_array('Missing', array_column($review, 1), true)
            && $this->input->isInteractive()
            && confirm($question, default: false)) {
            $scripts->applyScripts($original);
            outro('Added missing '.$name.' scripts.');
        }
    }

    /** @param list<string> $alternatives */
    private function reviewConfig(string $template, array $alternatives): void
    {
        $filename = $template;
        foreach ([$template, ...$alternatives] as $candidate) {
            $path = base_path($candidate);

            if (File::exists($path) || is_link($path)) {
                $filename = $candidate;

                break;
            }
        }

        $config = new ConfigDefault(base_path(), $template, $filename);
        $status = $config->configStatus();
        $this->table(['Configuration', 'Status'], [[$filename, $status]]);

        if ($status !== 'Matches default') {
            $this->output->writeln($config->configPreview($status), OutputInterface::OUTPUT_RAW);
        }

        if ($status === 'Missing' && $this->input->isInteractive() && confirm('Create '.$filename.'?', default: false)) {
            $config->createConfig();
            outro('Created '.$filename.'.');
        }
    }
}
