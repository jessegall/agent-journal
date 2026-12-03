<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StopSettledSubagent\StopSettledSubagentCommand;
use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Enums\CommandEntry;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The child's session of a job that ended stops; the child of a job still open keeps running.
 */
#[TestsCommand(StopSettledSubagentCommand::class)]
final class StopSettledSubagentTest extends TestCase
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

    public function test_an_open_jobs_child_keeps_running(): void
    {
        $job = $this->journal->jobOf('Reader');

        $this->stop($job->id);

        $this->assertSame($this->journal->sessionOf('Reader')->id, AgentSession::findLiveOfJob($job->id)?->id);
    }

    public function test_a_settled_jobs_child_stops_and_stopping_again_changes_nothing(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, 'Done.'));

        $this->stop($job->id);

        $this->assertNull(AgentSession::findLiveOfJob($job->id));
    }

    private function stop(string $jobId): void
    {
        $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'settled subagent',
            new StopSettledSubagentCommand($jobId),
        );
    }
}
