<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Agents\Models\AgentSession;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * A delegated job seeded through agents_start: its child is known by name, runs under the session bound to the job,
 * and the job is read back by the child's name.
 */
#[TestsMachinery(TestJournal::class)]
final class JournalSubagentsTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    public function test_a_delegated_jobs_child_runs_under_its_bound_session(): void
    {
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');

        $job = $this->journal->jobOf('Reader');

        $this->assertSame($this->journal->agentCalled('Reader')->id, $job->child_agent_id);
        $this->assertSame(AgentSession::findLiveOfJob($job->id)?->id, $this->journal->sessionOf('Reader')->id);
    }
}
