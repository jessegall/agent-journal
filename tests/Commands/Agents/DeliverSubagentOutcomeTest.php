<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\DeliverSubagentOutcome\DeliverSubagentOutcomeCommand;
use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Models\SubagentOrigin;
use App\Bus\Enums\CommandEntry;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use App\Sessions\Events\TurnWorkArrived;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * An ended job's outcome is kept once under its origin and handed to the parent's issuing session as work; a job still
 * open hands nothing.
 */
#[TestsCommand(DeliverSubagentOutcomeCommand::class)]
final class DeliverSubagentOutcomeTest extends TestCase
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

    public function test_an_ended_jobs_outcome_reaches_the_issuing_session_under_one_origin(): void
    {
        $job = $this->journal->jobOf('Reader');
        $key = SubagentOriginType::Outcome->keyFor($job->id);
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, 'Done.'));
        Event::fake([TurnWorkArrived::class]);

        $this->deliver($job->id);
        $this->deliver($job->id);

        Event::assertDispatchedTimes(TurnWorkArrived::class, 2);
        Event::assertDispatched(TurnWorkArrived::class, fn (TurnWorkArrived $work) => $work->originKey === $key
            && $work->sessionId === $job->issuing_session_id);
        $this->assertSame($job->id, SubagentOrigin::findWithKey($key)?->job_id);
    }

    public function test_an_open_job_hands_nothing(): void
    {
        $job = $this->journal->jobOf('Reader');
        Event::fake([TurnWorkArrived::class]);

        $this->deliver($job->id);

        Event::assertNotDispatched(TurnWorkArrived::class);
        $this->assertNull(SubagentOrigin::findWithKey(SubagentOriginType::Outcome->keyFor($job->id)));
    }

    private function deliver(string $jobId): void
    {
        $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'subagent outcome',
            new DeliverSubagentOutcomeCommand($jobId),
        );
    }
}
