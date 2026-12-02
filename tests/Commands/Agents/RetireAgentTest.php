<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Enums\SubagentOutcomeType;
use App\Models\Agents\AgentSession;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * Retiring an agent ends it for good: a parent's open delegated jobs end as failed and their children stop.
 */
#[TestsCommand(RetireAgentCommand::class)]
final class RetireAgentTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    public function test_a_retired_parents_open_jobs_end_as_failed_and_their_children_stop(): void
    {
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
        $job = $this->journal->jobOf('Reader');

        $this->journal->asOwner(new RetireAgentCommand($this->journal->agentCalled('Lead')->id));

        $this->assertSame(SubagentOutcomeType::Failed, $this->journal->jobOf('Reader')->outcome);
        $this->assertNull(AgentSession::findLiveOfJob($job->id));
    }
}
