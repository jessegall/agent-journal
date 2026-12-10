<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Projects\Commands\CreateProject\CreateProjectCommand;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * Makes the installation's own project while the installation runs agents itself; run again, it makes nothing twice.
 *
 * @deprecated
 */
final class ProvisionLocalProjectCommand extends Command
{
    protected $signature = 'projects:local-provision';

    protected $description = 'Create the local project';

    public function handle(
        #[Config('journal.processes.local_execution')]
        bool $isLocalExecution,
        #[Config('journal.processes.project_key')]
        string $projectKey,
        #[Config('journal.processes.project_label')]
        string $label,
        JournalCommandDispatcher $commands,
    ): int {
        if (! $isLocalExecution) {
            $this->info('Local execution is off, so no local project is made.');

            return self::SUCCESS;
        }

        $commands->run('projects local-provision', new CreateProjectCommand(
            $projectKey,
            $label,
        ));

        return self::SUCCESS;
    }
}
