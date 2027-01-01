<?php

declare(strict_types=1);

namespace App\Engine\Updates\Console;

use App\Engine\Updates\MigrationCompatibility;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Determines whether an update must hold requests to run pending migrations, and names the first that needs it.
 */
final class MigrationHoldCheck extends Command
{
    protected $signature = 'journal:migrations-can-roll';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.updates.console.migration_hold_check.description'));
    }

    /**
     * Gives success when each pending migration can run while the installed code serves.
     */
    public function handle(Migrator $migrator, Filesystem $files, MigrationCompatibility $compatibility): int
    {
        if (! $migrator->repositoryExists()) {
            return self::FAILURE;
        }

        $paths = [...$migrator->paths(), database_path('migrations')];
        $migrations = $migrator->getMigrationFiles($paths);
        $applied = array_fill_keys($migrator->getRepository()->getRan(), true);
        $pending = array_diff_key($migrations, $applied);

        foreach ($pending as $name => $file) {
            if (! $compatibility->allowsOldVersion($files->get($file))) {
                $this->line($name);

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
