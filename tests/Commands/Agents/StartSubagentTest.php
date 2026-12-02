<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AuthorizeSubagentAssignment\AuthorizeSubagentAssignmentCommand;
use App\Agents\Commands\ReadSubagentResult\ReadSubagentResultCommand;
use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Data\StartedSubagentData;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentStartRefused;
use App\Agents\Jobs\OpenSubagentSession;
use App\Models\Agents\Agent;
use App\Models\Agents\SubagentAssignment;
use App\Models\Agents\SubagentJob;
use App\Models\Messages\Message;
use App\States\StartPayloads\SubagentStart;
use App\States\StateBuilder;
use App\States\SubagentState;
use App\Values\DelegationPolicy;
use App\Values\ProfileBase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A root delegates under its owner's leave: a fresh child one level below it gets the brief, the parent waits and the
 * job runs through to the parent's result; a profile it may not delegate to, a missing assignment, a reached limit
 * and delegation switched off are refused.
 */
#[TestsCommand(StartSubagentCommand::class)]
final class StartSubagentTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string BRIEF = 'Read the code and report what you find.';

    private const string REPORT = 'The code reads as described.';

    protected function setUp(): void
    {
        parent::setUp();

        $rights = new DelegationPolicy(['agent'], directLimit: 1);
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: $rights);
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead');
    }

    public function test_a_root_delegates_a_fresh_child_with_its_brief_and_waits_on_the_job(): void
    {
        Bus::fake([OpenSubagentSession::class]);
        $this->authorize();

        $started = $this->start('Reader');
        $job = SubagentJob::query()->findOrFail($started->jobId);
        $child = Agent::findWithId($started->childId)->get();
        $lead = $this->journal->agentCalled('Lead');

        $this->assertSame([$lead->id, $lead->id, 1], [$child->parent_agent_id, $child->root_id, $child->depth]);
        $this->assertSame([$child->id, $started->inboxId], [$job->child_agent_id, $job->inbox_id]);
        $this->assertSame(self::BRIEF, Message::resolveBody($started->briefId));
        Bus::assertDispatched(
            OpenSubagentSession::class,
            fn (OpenSubagentSession $sessionStart) => $sessionStart->jobId === $job->id,
        );
        $this->journal->stateOn('Lead', $this->waitOn($job->id), fn (StateHandle $wait) => $wait
            ->tick(fn (StateAssert $state) => $state->where('hasEnded', false)));
    }

    public function test_a_profile_outside_the_parents_rights_is_refused(): void
    {
        $this->authorize();
        $this->expectExceptionObject(SubagentStartRefused::profileNotDelegable('lead'));

        $this->journal->runAs('Lead', new StartSubagentCommand('lead', 'Reader', self::BRIEF));
    }

    public function test_a_root_without_an_open_assignment_is_refused(): void
    {
        $this->expectExceptionObject(SubagentStartRefused::noOpenAssignment($this->journal->agentCalled('Lead')->id));

        $this->start('Reader');
    }

    public function test_a_reached_limit_names_its_counter_and_starts_nothing(): void
    {
        $this->authorize();
        $this->start('Reader');
        $this->expectExceptionObject(SubagentStartRefused::limitReached('direct children', 1, 1));

        $this->start('Second reader');
    }

    public function test_with_delegation_switched_off_every_start_is_refused(): void
    {
        $this->authorize();
        config(['journal.agents.delegation' => false]);
        $this->expectExceptionObject(SubagentStartRefused::delegationOff());

        $this->start('Reader');
    }

    public function test_the_owners_leave_carries_a_job_through_to_the_parents_result(): void
    {
        $this->journal->sharedInbox('Owner', 'Lead');
        $ownerInbox = $this->journal->sharedInboxOf('Owner', 'Lead');
        $leave = $this->journal->postMessage('Owner', $ownerInbox, 'Delegate the reading.');
        $assignmentId = $this->journal->asOwner(
            new AuthorizeSubagentAssignmentCommand($this->journal->agentCalled('Lead')->id, $leave->id),
        );
        $this->journal->delegatedJob('Lead', 'Reader', self::BRIEF);
        $job = $this->journal->jobOf('Reader');

        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, self::REPORT));
        $result = $this->journal->runAs('Lead', new ReadSubagentResultCommand($job->id));

        $this->assertSame($assignmentId, $job->assignment_id);
        $this->assertSame(
            [SubagentOutcomeType::Reported->value, self::REPORT],
            [$result->outcome, $result->reportBody],
        );
    }

    private function start(string $name): StartedSubagentData
    {
        return $this->journal->runAs('Lead', new StartSubagentCommand('agent', $name, self::BRIEF));
    }

    private function authorize(): void
    {
        $lead = $this->journal->agentCalled('Lead');
        $owner = $this->journal->actorCalled('Owner');
        SubagentAssignment::create($owner, $lead, 'message-1', CarbonImmutable::now()->addHour());
    }

    private function waitOn(string $jobId): SubagentState
    {
        return $this->app->make(StateBuilder::class)->makeAs(
            SubagentState::class,
            new SubagentStart($jobId, $this->journal->agentCalled('Lead')->id),
        );
    }
}
