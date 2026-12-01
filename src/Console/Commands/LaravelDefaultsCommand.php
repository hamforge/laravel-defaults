<?php

declare(strict_types=1);

namespace LaravelDefaults\LaravelDefaults\Console\Commands;

use Illuminate\Console\Command;

class LaravelDefaultsCommand extends Command
{
    /**
     * The command signature.
     */
    protected $signature = 'laravel-defaults:placeholder';

    /**
     * The command description.
     */
    protected $description = 'Placeholder Artisan command shipped by the package laravel-defaults.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->line('LaravelDefaults placeholder command executed.');

        return self::SUCCESS;
    }
}
