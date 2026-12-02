<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Commands\CancelSubagentAssignment\CancelSubagentAssignmentCommand as CancelAssignment;
use App\Bus\Contracts\OwnerCommands;
use Illuminate\Console\Command;

/**
 * The owner cancels a root agent's assignment: it closes, and its open jobs are fenced to be stopped.
 */
final class CancelSubagentAssignmentCommand extends Command
{
    protected $signature = 'assignment:cancel
        {agent : The root agent id}
        {assignment : The assignment id}';

    protected $description = "Cancel a root agent's assignment and stop its open jobs";

    public function handle(OwnerCommands $commands): int
    {
        $commands->run(new CancelAssignment((string) $this->argument('agent'), (string) $this->argument('assignment')));

        $this->line("Assignment {$this->argument('assignment')} is cancelled.");

        return self::SUCCESS;
    }
}
