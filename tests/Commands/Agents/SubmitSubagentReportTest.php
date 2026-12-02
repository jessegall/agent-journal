<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentJobClosed;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Events\Web\AgentActivityChanged;
use App\Models\Agents\AgentSession;
use App\Models\Messages\Message;
use App\Values\DelegationPolicy;
use App\Values\ProfileBase;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The child reports from the session bound to its job: the report replies to the brief, ends the job once, stops the
 * child's session and tells the owner's open views; a second report and one from any other session are refused.
 */
#[TestsCommand(SubmitSubagentReportCommand::class)]
final class SubmitSubagentReportTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string REPORT = 'The code reads as described.';

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['agent']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
    }

    public function test_the_bound_child_reports_once_and_its_session_stops(): void
    {
        $job = $this->journal->jobOf('Reader');

        $reportId = $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, self::REPORT));
        $report = Message::findWithId($reportId);
        $settled = $this->journal->jobOf('Reader');

        $this->assertSame(
            [SubagentOutcomeType::Reported, $reportId],
            [$settled->outcome, $settled->report_message_id],
        );
        $this->assertSame([$job->brief_message_id, $job->id], [$report->target_message_id, $report->subagent_job_id]);
        $this->assertNull(AgentSession::findLiveOfJob($job->id));
    }

    public function test_the_owners_open_views_are_told_once_the_report_commits(): void
    {
        $job = $this->journal->jobOf('Reader');
        Event::fake([AgentActivityChanged::class]);

        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, self::REPORT));

        Event::assertDispatched(
            AgentActivityChanged::class,
            fn (AgentActivityChanged $change) => $change->broadcastOn() !== [],
        );
    }

    public function test_a_job_with_open_jobs_delegated_under_it_cannot_report_yet(): void
    {
        config(['journal.agents.nested_delegation' => true]);
        $nester = TestProposals::profile('nester', ProfileBase::agent(), delegation: new DelegationPolicy(['agent']));
        $chief = TestProposals::profile('chief', ProfileBase::agent(), delegation: new DelegationPolicy(['nester']));
        $this->journal->activatedProfile(TestProposals::of($chief, $nester))->agent('Chief', 'chief')
            ->delegatedJob('Chief', 'Planner', 'Plan the change.', 'nester')
            ->delegatedJob('Planner', 'Helper', 'Look up one file.');
        $job = $this->journal->jobOf('Planner');

        $this->expectExceptionObject(SubagentMessageRefused::nestedJobsOpen($job->id));

        $this->journal->runAs('Planner', new SubmitSubagentReportCommand($job->id, self::REPORT));
    }

    public function test_a_second_report_is_refused(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, self::REPORT));
        $this->expectExceptionObject(SubagentJobClosed::forJob($job->id));

        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, 'Again.'));
    }

    public function test_a_session_not_bound_to_the_job_is_refused(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->expectExceptionObject(SubagentMessageRefused::notBoundToJob($job->id));

        $this->journal->runAs('Lead', new SubmitSubagentReportCommand($job->id, self::REPORT));
    }
}
