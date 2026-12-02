<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Commands\AuthorizeSubagentAssignment\AuthorizeSubagentAssignmentCommand as AuthorizeAssignment;
use App\Agents\Models\SubagentAssignment;
use App\Bus\Contracts\OwnerCommands;
use Illuminate\Console\Command;

/**
 * The owner lets a root agent delegate work under one of the owner's own messages in its conversation; asking again
 * with the same message prints the same assignment.
 */
final class AuthorizeSubagentAssignmentCommand extends Command
{
    protected $signature = 'assignment:authorize
        {agent : The root agent id}
        {message : The id of the owner message that authorizes the work}';

    protected $description = 'Let a root agent delegate work under one of your messages';

    public function handle(OwnerCommands $commands): int
    {
        $assignmentId = $commands->run(new AuthorizeAssignment(
            (string) $this->argument('agent'),
            (string) $this->argument('message'),
        ));

        $assignment = SubagentAssignment::query()->findOrFail($assignmentId);

        $this->line("Assignment {$assignment->id} is open until {$assignment->deadline_at->toIso8601String()}.");

        return self::SUCCESS;
    }
}
