<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Commands\CloseSubagentAssignment\CloseSubagentAssignmentCommand as CloseAssignment;
use App\Bus\Contracts\OwnerCommands;
use Illuminate\Console\Command;

/**
 * The owner closes a root agent's assignment: no new job starts under it, and the open jobs finish.
 */
final class CloseSubagentAssignmentCommand extends Command
{
    protected $signature = 'assignment:close
        {agent : The root agent id}
        {assignment : The assignment id}';

    protected $description = "Close a root agent's assignment to new delegated work";

    public function handle(OwnerCommands $commands): int
    {
        $commands->run(new CloseAssignment((string) $this->argument('agent'), (string) $this->argument('assignment')));

        $this->line("Assignment {$this->argument('assignment')} is closed.");

        return self::SUCCESS;
    }
}
