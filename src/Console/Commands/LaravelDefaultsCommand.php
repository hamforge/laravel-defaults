<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Console\Commands;

use Illuminate\Console\Command;
use LaravelDefaults\LaravelDefaults\Defaults\GitignoreDefaults;
use RuntimeException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\outro;

class LaravelDefaultsCommand extends Command
{
    protected $signature = 'hamforge:defaults';

    protected $description = 'Review and apply Hamforge defaults for this Laravel project';

    public function handle(): int
    {
        intro('Hamforge Defaults');

        $gitignore = new GitignoreDefaults(base_path('.gitignore'));

        try {
            $original = $gitignore->read();
            $review = $gitignore->review($original);

            $this->table(['Category', '.gitignore rule', 'Status'], $review);

            if (! in_array('Proposed', array_column($review, 'status'), true)) {
                outro('No .gitignore changes proposed.');

                return self::SUCCESS;
            }

            if (! $this->input->isInteractive() || ! confirm('Add the proposed .gitignore rules?', default: false)) {
                outro('No files changed.');

                return self::SUCCESS;
            }

            $gitignore->apply($original, $review);
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        outro('Updated .gitignore.');

        return self::SUCCESS;
    }
}
