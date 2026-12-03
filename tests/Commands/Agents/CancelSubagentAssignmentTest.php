<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AuthorizeSubagentAssignment\AuthorizeSubagentAssignmentCommand;
use App\Agents\Commands\CancelSubagentAssignment\CancelSubagentAssignmentCommand;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentAssignmentRefused;
use App\Agents\Models\SubagentAssignment;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner cancels a root agent's assignment: it closes and is fenced once, the open jobs of its tree end as
 * cancelled, and another agent cannot cancel it.
 */
#[TestsCommand(CancelSubagentAssignmentCommand::class)]
final class CancelSubagentAssignmentTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    public function test_the_assignment_closes_and_another_agent_cannot_cancel_it(): void
    {
        $this->journal->owner()->agent('Main')->agent('Other')->sharedInbox('Owner', 'Main');
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Main'), 'Delegate.');
        $agentId = $this->journal->agentCalled('Main')->id;
        $assignmentId = $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand($agentId, $message->id));

        $this->assertThrows(
            fn () => $this->journal->asOwner(new CancelSubagentAssignmentCommand($this->journal->agentCalled('Other')->id, $assignmentId)),
            SubagentAssignmentRefused::class,
        );
        $this->journal->asOwner(new CancelSubagentAssignmentCommand($agentId, $assignmentId));
        $this->journal->asOwner(new CancelSubagentAssignmentCommand($agentId, $assignmentId));

        $assignment = SubagentAssignment::query()->findOrFail($assignmentId);
        $this->assertSame([true, true], [$assignment->closed_at !== null, $assignment->cancelled_at !== null]);
    }

    public function test_cancelling_ends_the_open_jobs_of_its_tree_as_cancelled(): void
    {
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
        $job = $this->journal->jobOf('Reader');

        $this->journal->asOwner(new CancelSubagentAssignmentCommand($job->parent_agent_id, $job->assignment_id));

        $this->assertSame(SubagentOutcomeType::Cancelled, $this->journal->jobOf('Reader')->outcome);
    }
}
