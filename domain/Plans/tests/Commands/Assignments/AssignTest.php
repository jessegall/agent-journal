<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands\Assignments;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Assignments\AssignmentGroup;
use App\Assignments\Commands\Assign\AssignCommand;
use App\Assignments\Exceptions\AssignmentConflict;
use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Inboxes\Models\Inbox;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Records\Models\AssignmentRecord;
use App\Resolvers\Inboxes\NamedInboxResolver;
use App\Shell\Enums\ReceiptStatus;
use App\Skills\Exceptions\RequestKeyConflict;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Plans\PlansDomain;
use Domain\Plans\Support\PlanAssignmentGroup;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A record given to an actor at main is held by main and names both, an actor in no forwarding inbox keeps it, an
 * agent of another project is refused, and a changed recipient under the same key conflicts.
 */
#[TestsCommand(AssignCommand::class)]
final class AssignTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * A signed start of the read-only subagent needs its profile, which Profiles ships.
     */
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(PlansDomain::class);
    }

    private const array TABLES = [
        'users',
        'agents',
        'tasks',
        'inboxes',
        'inbox_members',
        'assignments',
        'shell_receipts',
        'agent_sessions',
        'session_tokens',
        'number_groups',
        'agent_stacks',
        'plans',
        'phases',
        'phase_tasks',
    ];

    private AssigneeIdentity $builder;

    private RecordIdentity $phase;

    private const string KEY = '01JD8X0G9M3QZ6V4K2CLIKEY001';

    private TestStart $subagent;

    private Task $task;

    private TestStart $main;

    private User $owner;

    private TestStart $start;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installInboxes();

        $this->journal->owner();
    }

    public function test_a_task_given_to_the_actor_at_main_is_held_by_main_and_names_both(): void
    {
        $main = NamedInboxResolver::withName(Inbox::MAIN)->resolve()->get();
        $agent = $this->journal->idleAgent('Main', 'agent')->agentCalled('Main');
        $main->createInboxMember(ActorReference::of($agent), CarbonImmutable::now());
        $task = Task::factory()->create()->assignmentIdentity();

        $this->app->make(RequestKey::class)->set((string) Str::ulid());
        $result = $this->app->make(CommandBus::class)->run(new AssignCommand($agent->assigneeIdentity(), $task))->get();

        $held = AssignmentRecord::query()->forRecord($task)->sole()->toAssignment->holder();
        $this->assertTrue($held->isSameAs($main->assigneeIdentity()));
        $this->assertTrue($result->requests[0]->requested->isSameAs($agent->assigneeIdentity()));
        $this->assertTrue($result->requests[0]->resolved->isSameAs($main->assigneeIdentity()));
    }

    public function test_an_actor_in_no_forwarding_inbox_keeps_the_task(): void
    {
        $agent = $this->journal->idleAgent('Builder', 'read-only-subagent')->agentCalled('Builder');
        $task = Task::factory()->create()->assignmentIdentity();

        $this->app->make(RequestKey::class)->set((string) Str::ulid());
        $this->app->make(CommandBus::class)->run(new AssignCommand($agent->assigneeIdentity(), $task));

        $held = AssignmentRecord::query()->forRecord($task)->sole()->toAssignment->holder();
        $this->assertTrue($held->isSameAs($agent->assigneeIdentity()));
    }

    public function test_a_task_given_to_an_agent_of_another_project_is_refused_and_stays_unassigned(): void
    {
        $this->journal->project('Shop');
        $agent = $this->journal->idleAgent('Shopper', 'read-only-subagent', 'Shop')->agentCalled('Shopper');
        $task = Task::factory()->create()->assignmentIdentity();

        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(
                new AssignCommand($agent->assigneeIdentity(), $task),
            ),
            CrossProjectEdge::class,
        );

        $this->assertSame(0, AssignmentRecord::query()->forRecord($task)->count());
    }

    public function test_a_changed_recipient_under_the_same_key_conflicts(): void
    {
        $builder = $this->journal->idleAgent('Builder', 'read-only-subagent')->agentCalled('Builder');
        $reviewer = $this->journal->idleAgent('Reviewer', 'read-only-subagent')->agentCalled('Reviewer');
        $task = Task::factory()->create()->assignmentIdentity();
        $bus = $this->app->make(CommandBus::class);
        $this->app->make(RequestKey::class)->set('assign-once');
        $bus->run(new AssignCommand($builder->assigneeIdentity(), $task));

        $this->app->make(RequestKey::class)->set('assign-once');

        $this->assertThrows(
            fn () => $bus->run(new AssignCommand($reviewer->assigneeIdentity(), $task)),
            RequestKeyConflict::class,
        );
    }

    public function test_the_admitted_user_assigns_as_itself_without_an_agent_session(): void
    {
        $this->owner = $this->journal->ownerUser();
        $this->subagent = $this->journal->signedStart('Reader', 'read-only-subagent');
        $ownedTask = $this->tasks()->createTask('Write the commands')->assignmentIdentity();
        $subagentTask = $this->tasks()->createTask('For an agent')->assignmentIdentity();
        $sessions = AgentSession::query()->withoutGlobalScopes()->count();

        $this->journal->asOwner(new AssignCommand(AssigneeIdentity::of($this->owner), $ownedTask));
        $this->journal->asOwner(new AssignCommand(AssigneeIdentity::of($this->subagent->agent), $subagentTask));

        $this->assertTrue($this->holderOf($ownedTask)->isSameAs(AssigneeIdentity::of($this->owner)));
        $this->assertTrue($this->holderOf($subagentTask)->isSameAs(AssigneeIdentity::of($this->subagent->agent)));
        $this->assertSame($sessions, AgentSession::query()->withoutGlobalScopes()->count());
    }

    public function test_a_completed_assignment_write_keeps_its_completed_receipt(): void
    {
        $this->journal->idleAgent('Test agent')->startSession('Test agent', 'Test agent');
        $this->start = $this->journal->testStartCalled('Test agent');
        $task = Task::factory()->create(['title' => 'Keyed']);
        $command = new AssignCommand(AssigneeIdentity::of($this->start->agent), $task->assignmentIdentity());

        $this->journal->actAsAgentIds($this->start->agent->id, $this->start->session->id)->run($command, self::KEY);

        $this->journal->assertReceiptStatus($this->journal->commandReceipt($command, self::KEY), ReceiptStatus::Completed);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }

    private function holderOf(RecordIdentity $record): AssigneeIdentity
    {
        return AssignmentRecord::query()->forRecord($record)->sole()->toAssignment->holder();
    }

    public function test_the_root_and_its_records_go_to_the_holder_together(): void
    {
        $this->seedPhase();
        $this->journal->run(new AssignCommand($this->builder, $this->group()));

        $this->assertSame([$this->builder->id, $this->builder->id], $this->holderIds());
    }

    public function test_a_root_another_holder_has_is_refused(): void
    {
        $this->seedPhase();
        $this->journal->run(new AssignCommand($this->builder, $this->group()));
        $reviewer = AssigneeIdentity::of($this->journal->idleAgent('Reviewer', 'read-only-subagent')->agentCalled('Reviewer'));

        $this->assertThrows(
            fn () => $this->journal->run(new AssignCommand($reviewer, $this->group())),
            AssignmentConflict::class,
        );
    }

    /**
     * A builder and a plan whose one phase holds an open task, for the group cases.
     */
    private function seedPhase(): void
    {
        $this->journal->idleAgent('Builder', 'read-only-subagent');
        $this->builder = AssigneeIdentity::of($this->journal->agentCalled('Builder'));
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Open');
        $open = $tasks->taskCalled('Open')->assignmentIdentity();
        $plans = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release')
            ->withPlan('Release', fn (TestPlan $plan) => $plan->addPhase('Working'))
            ->withPhase('Working', fn (TestPhase $phase) => $phase->withTasks($open));
        $this->phase = $plans->phaseCalled('Working')->assignmentIdentity();
    }

    private function group(): AssignmentGroup
    {
        return $this->app->make(PlanAssignmentGroup::class)->for($this->phase);
    }

    /**
     * @return list<string>
     */
    private function holderIds(): array
    {
        return array_values(AssignmentRecord::query()->pluck('holder_id')->all());
    }
}
