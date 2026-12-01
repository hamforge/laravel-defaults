<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use LaravelDefaults\LaravelDefaults\Defaults\GitignoreDefaults;
use LaravelDefaults\LaravelDefaults\Defaults\PackageDefaults;
use LaravelDefaults\LaravelDefaults\Defaults\PintDefaults;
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
            $this->reviewPint();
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

        if ($selected === [] || ! confirm('Install the selected packages?', default: false)) {
            return;
        }

        $packages->install(
            $selected,
            fn (string $chunk) => $this->output->write($chunk, options: OutputInterface::OUTPUT_RAW),
        );

        outro('Installed the selected packages.');
    }

    private function reviewPint(): void
    {
        $pint = new PintDefaults(base_path());

        if (! $pint->available()) {
            return;
        }

        $this->components->info('Laravel Pint');
        $status = $pint->configStatus();
        $this->table(['Configuration', 'Status'], [['pint.json', $status]]);

        if ($status !== 'Matches default') {
            $this->output->writeln($pint->configPreview($status), OutputInterface::OUTPUT_RAW);
        }

        if ($status === 'Missing' && $this->input->isInteractive() && confirm('Create pint.json?', default: false)) {
            $pint->createConfig();
            outro('Created pint.json.');
        }

        $original = File::get(base_path('composer.json'));
        $review = $pint->reviewScripts($original);
        $this->table(['Composer script', 'Status', 'Current', 'Default'], $review);

        if (in_array('Missing', array_column($review, 1), true)
            && $this->input->isInteractive()
            && confirm('Add missing Pint scripts to composer.json?', default: false)) {
            $pint->applyScripts($original);
            outro('Added missing Pint scripts.');
        }
    }
}
