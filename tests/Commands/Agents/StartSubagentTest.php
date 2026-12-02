<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AuthorizeSubagentAssignment\AuthorizeSubagentAssignmentCommand;
use App\Agents\Commands\ReadSubagentResult\ReadSubagentResultCommand;
use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Data\StartedSubagentData;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentStartRefused;
use App\Agents\Jobs\OpenSubagentSession;
use App\Models\Agents\Agent;
use App\Models\Agents\SubagentAssignment;
use App\Models\Agents\SubagentJob;
use App\Models\Messages\Message;
use App\Profiles\Enums\InstancePolicy;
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
use Tests\Support\TestProjects;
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

    public function test_an_agent_on_a_delegated_job_is_refused_a_start_while_nesting_is_off(): void
    {
        $this->arrangeNester();
        $this->expectExceptionObject(SubagentStartRefused::nestedNotAdmitted($this->journal->agentCalled('Planner')->id));

        $this->journal->runAs('Planner', new StartSubagentCommand('agent', 'Helper', self::BRIEF));
    }

    public function test_a_nested_job_is_held_to_the_job_it_was_delegated_under(): void
    {
        $this->arrangeNester();
        config(['journal.agents.nested_delegation' => true]);
        $planner = $this->journal->jobOf('Planner');

        $started = $this->journal->runAs('Planner', new StartSubagentCommand('agent', 'Helper', self::BRIEF));
        $nested = SubagentJob::query()->findOrFail($started->jobId);

        $this->assertSame([$planner->id, $planner->assignment_id], [$nested->authorizing_parent_job_id, $nested->assignment_id]);
        $this->assertFalse($nested->deadline_at->isAfter($planner->deadline_at));
    }

    public function test_a_child_that_would_write_where_it_can_have_no_branch_of_its_own_is_refused(): void
    {
        $this->authorize();
        config(['journal.agents.writing_delegation' => true]);
        $projectId = TestProjects::localWorkspace()->projectId;
        $this->expectExceptionObject(SubagentStartRefused::noOwnBranch($projectId));

        $this->start('Writer');
    }

    public function test_an_idle_child_takes_a_new_job_in_the_same_inbox(): void
    {
        $this->authorize();
        config(['journal.agents.subagent_reuse' => true]);
        $first = $this->start('Reader');
        $this->journal->runAs('Lead', new StopSubagentCommand($first->jobId));

        $again = $this->journal->runAs(
            'Lead',
            new StartSubagentCommand('agent', 'Reader', self::BRIEF, reuseChildId: $first->childId),
        );

        $this->assertSame([$first->childId, $first->inboxId], [$again->childId, $again->inboxId]);
        $this->assertNotSame($first->jobId, $again->jobId);
    }

    public function test_with_reuse_switched_off_a_named_child_is_refused(): void
    {
        $this->authorize();
        $this->expectExceptionObject(SubagentStartRefused::reuseOff());

        $this->journal->runAs('Lead', new StartSubagentCommand('agent', 'Reader', self::BRIEF, reuseChildId: 'child-1'));
    }

    public function test_a_profile_that_runs_one_at_a_time_is_held_by_one_job(): void
    {
        config(['journal.agents.single_profiles' => true]);
        $single = TestProposals::profile('single', ProfileBase::agent(), instances: InstancePolicy::Single);
        $chief = TestProposals::profile('chief', ProfileBase::agent(), delegation: new DelegationPolicy(['single']));
        $this->journal->activatedProfile(TestProposals::of($chief, $single))->agent('Chief', 'chief')
            ->delegatedJob('Chief', 'First', self::BRIEF, 'single');
        $this->expectExceptionObject(SubagentStartRefused::profileInUse('single'));

        $this->journal->runAs('Chief', new StartSubagentCommand('single', 'Second', self::BRIEF));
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

    /**
     * A chief whose child, the planner, may delegate in turn.
     */
    private function arrangeNester(): void
    {
        $nester = TestProposals::profile('nester', ProfileBase::agent(), delegation: new DelegationPolicy(['agent']));
        $chief = TestProposals::profile('chief', ProfileBase::agent(), delegation: new DelegationPolicy(['nester']));
        $this->journal->activatedProfile(TestProposals::of($chief, $nester))->agent('Chief', 'chief')
            ->delegatedJob('Chief', 'Planner', self::BRIEF, 'nester');
    }
}
