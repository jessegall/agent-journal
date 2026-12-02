<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Data\StartedSubagentData;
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
 * A root agent delegates a job under its owner's open assignment: the fresh child sits one level below it, the brief
 * is the pair's first message, the parent waits on the job and the child's session starts after the commit; a
 * profile it may not delegate to, a missing assignment and a reached limit are refused.
 */
#[TestsCommand(StartSubagentCommand::class)]
final class StartSubagentTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string BRIEF = 'Read the code and report what you find.';

    protected function setUp(): void
    {
        parent::setUp();

        $rights = new DelegationPolicy(['agent'], directLimit: 1);
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: $rights);
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead');
        Bus::fake([OpenSubagentSession::class]);
    }

    public function test_a_root_delegates_a_fresh_child_with_its_brief_and_waits_on_the_job(): void
    {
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
