<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ReconcileSubagents\ReconcileSubagentsCommand;
use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Jobs\OpenSubagentSession;
use App\Agents\Jobs\StopSettledSubagentSession;
use App\Agents\Models\AgentSession;
use App\Agents\Models\SubagentAssignment;
use App\Agents\Models\SubagentJob;
use App\Bus\Enums\CommandEntry;
use App\Console\Commands\ReconcileSubagentsConsoleCommand;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use App\Sessions\Events\TurnWorkArrived;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A sweep ends a job past its deadline as timed out and stops its child, starts a lost child session again, and stops
 * an ended job's child again when its first stop never happened.
 */
#[TestsCommand(ReconcileSubagentsCommand::class)]
final class ReconcileSubagentsTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead');
    }

    public function test_an_overdue_job_ends_as_timed_out_and_its_child_stops(): void
    {
        $this->journal->delegatedJob('Lead', 'Reader', 'Read the code.');
        $job = $this->journal->jobOf('Reader');
        $this->travelTo($job->deadline_at->addSecond());

        $this->sweep();

        $this->assertSame(SubagentOutcomeType::TimedOut, $this->journal->jobOf('Reader')->outcome);
        $this->assertNull(AgentSession::findLiveOfJob($job->id));
    }

    public function test_a_lost_session_start_is_tried_again_a_minute_on(): void
    {
        Bus::fake([OpenSubagentSession::class]);
        $lead = $this->journal->agentCalled('Lead');
        $owner = $this->journal->actorCalled('Owner');
        SubagentAssignment::create($owner, $lead, 'message-1', CarbonImmutable::now()->addHour());
        $this->journal->runAs('Lead', new StartSubagentCommand('read-only-helper', 'Reader', 'Read the code.'));
        $job = SubagentJob::findLockedOpenOfAgent($lead->id)[0];
        $this->travel(61)->seconds();

        $this->sweep();

        Bus::assertDispatchedTimes(OpenSubagentSession::class, 2);
        $this->assertTrue(SubagentJob::findWithId($job->id)->launch_due_at?->isAfter(CarbonImmutable::now()));
    }

    public function test_an_ended_jobs_child_whose_stop_never_happened_is_stopped_again(): void
    {
        Event::fake([TurnWorkArrived::class]);
        $this->journal->delegatedJob('Lead', 'Reader', 'Read the code.');
        $job = $this->journal->jobOf('Reader');
        Bus::fake([StopSettledSubagentSession::class]);
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, 'Done.'));

        $this->sweep();

        Bus::assertDispatchedTimes(StopSettledSubagentSession::class, 2);
        $this->assertTrue(SubagentJob::findWithId($job->id)->cleanup_due_at?->isAfter(CarbonImmutable::now()));
    }

    private function sweep(): int
    {
        return $this->journal->runAsJournal(
            CommandEntry::HostControl,
            ReconcileSubagentsConsoleCommand::TRUSTED_ENTRY,
            new ReconcileSubagentsCommand(),
        );
    }
}
