<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AuthorizeSubagentAssignment\AuthorizeSubagentAssignmentCommand;
use App\Agents\Commands\CloseSubagentAssignment\CloseSubagentAssignmentCommand;
use App\Agents\Exceptions\SubagentAssignmentRefused;
use App\Agents\Models\SubagentAssignment;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner closes a root agent's assignment once; closing it again changes nothing, and another agent cannot close it.
 */
#[TestsCommand(CloseSubagentAssignmentCommand::class)]
final class CloseSubagentAssignmentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_assignment_closes_and_another_agent_cannot_close_it(): void
    {
        $this->journal->owner()->agent('Main')->agent('Other')->sharedInbox('Owner', 'Main');
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Main'), 'Delegate.');
        $agentId = $this->journal->agentCalled('Main')->id;
        $assignmentId = $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand($agentId, $message->id));

        $this->assertThrows(
            fn () => $this->journal->asOwner(new CloseSubagentAssignmentCommand($this->journal->agentCalled('Other')->id, $assignmentId)),
            SubagentAssignmentRefused::class,
        );
        $this->journal->asOwner(new CloseSubagentAssignmentCommand($agentId, $assignmentId));
        $this->journal->asOwner(new CloseSubagentAssignmentCommand($agentId, $assignmentId));

        $assignment = SubagentAssignment::query()->findOrFail($assignmentId);
        $this->assertSame([true, false], [$assignment->closed_at !== null, $assignment->cancelled_at !== null]);
    }
}
