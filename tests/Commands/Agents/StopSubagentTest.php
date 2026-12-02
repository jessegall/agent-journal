<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Models\Agents\AgentSession;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A parent stops a job it delegated: an open job ends as cancelled and its child stops, a job that already ended keeps
 * its outcome, and a job of another parent is refused.
 */
#[TestsCommand(StopSubagentCommand::class)]
final class StopSubagentTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
    }

    public function test_an_open_job_ends_as_cancelled_and_its_child_stops(): void
    {
        $job = $this->journal->jobOf('Reader');

        $outcome = $this->journal->runAs('Lead', new StopSubagentCommand($job->id));

        $this->assertSame(SubagentOutcomeType::Cancelled->value, $outcome);
        $this->assertSame(SubagentOutcomeType::Cancelled, $this->journal->jobOf('Reader')->outcome);
        $this->assertNull(AgentSession::findLiveOfJob($job->id));
    }

    public function test_a_job_that_already_ended_keeps_its_outcome(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, 'Done.'));

        $outcome = $this->journal->runAs('Lead', new StopSubagentCommand($job->id));

        $this->assertSame(SubagentOutcomeType::Reported->value, $outcome);
    }

    public function test_a_job_of_another_parent_is_refused(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->expectExceptionObject(SubagentMessageRefused::notYourJob($job->id));

        $this->journal->runAs('Reader', new StopSubagentCommand($job->id));
    }
}
