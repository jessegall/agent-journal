<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands\Assignments;

use App\Access\Models\User;
use App\Agents\Models\Agent;
use App\Assignments\AssignmentGroup;
use App\Assignments\Commands\Assign\AssignCommand;
use App\Assignments\Commands\Reassign\ReassignCommand;
use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * An agent and a user are assigned a record and it is reassigned from one to the other.
 */
#[TestsCommand(ReassignCommand::class)]
final class ReassignTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'agents',
        'tasks',
        'assignments',
        'shell_receipts',
        'agent_stacks',
        'inboxes',
        'inbox_members',
        'plans',
        'phases',
        'phase_tasks',
        'number_groups',
    ];

    private AssigneeIdentity $builder;

    private RecordIdentity $phase;

    private RecordIdentity $openTask;

    public function test_an_agent_and_a_user_are_assigned_and_reassigned_through_the_assign_command(): void
    {
        $owner = $this->journal->owner()->ownerUser();
        $agent = $this->journal->idleAgent('Builder', 'read-only-subagent')->agentCalled('Builder');
        $task = Task::factory()->create(['title' => 'Write the reader'])->assignmentIdentity();
        $this->journal->actAsUserId($owner->id);
        $bus = $this->app->make(CommandBus::class);

        $this->app->make(RequestKey::class)->set((string) Str::ulid());
        $toAgent = $bus->run(new AssignCommand($agent->assigneeIdentity(), $task))->get()->outcomes[0]->current;
        $this->assertTrue($toAgent->holder()->isSameAs(new AssigneeIdentity('agent', $agent->id)));

        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        $toUser = $bus->run(new ReassignCommand($toAgent->reference, $owner->assigneeIdentity(), $task))->get()
            ->outcomes[0]->current;

        $this->assertTrue($toUser->holder()->isSameAs(new AssigneeIdentity('user', (string) $owner->id)));

        $record = AssignmentRecord::query()->sole();
        $this->assertSame('user', $record->holder_type);
        $this->assertTrue($record->toAssignment->holder()->isSameAs($owner->assigneeIdentity()));
    }

    public function test_a_reassignment_to_an_agent_of_another_project_is_refused_and_the_holder_stays(): void
    {
        $owner = $this->journal->owner()->project('Shop')->ownerUser();
        $agent = $this->journal->idleAgent('Builder', 'read-only-subagent')->agentCalled('Builder');
        $stranger = $this->journal->idleAgent('Shopper', 'read-only-subagent', 'Shop')->agentCalled('Shopper');
        $task = Task::factory()->create(['title' => 'Write the reader'])->assignmentIdentity();
        $this->journal->actAsUserId($owner->id);
        $bus = $this->app->make(CommandBus::class);
        $this->app->make(RequestKey::class)->set((string) Str::ulid());
        $held = $bus->run(new AssignCommand($agent->assigneeIdentity(), $task))->get()->outcomes[0]->current;

        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        $this->assertThrows(
            fn () => $bus->run(new ReassignCommand($held->reference, $stranger->assigneeIdentity(), $task)),
            CrossProjectEdge::class,
        );

        $this->assertSame($agent->id, AssignmentRecord::query()->sole()->holder_id);
    }

    public function test_the_group_moves_to_the_new_holder(): void
    {
        $this->seedPhase();
        $given = $this->journal->run(new AssignCommand($this->builder, $this->group()))->get();
        $root = $given->outcomes[0]->current->reference;
        $reviewer = AssigneeIdentity::of($this->journal->idleAgent('Reviewer', 'read-only-subagent')->agentCalled('Reviewer'));

        $this->journal->run(new ReassignCommand($root, $reviewer, $this->group()));

        $this->assertSame([$reviewer->id, $reviewer->id], $this->holderIds());
    }

    /**
     * A builder and a plan whose one phase holds an open task, for the group cases.
     */
    private function seedPhase(): void
    {
        $this->journal->owner()->idleAgent('Builder', 'read-only-subagent');
        $this->builder = AssigneeIdentity::of($this->journal->agentCalled('Builder'));
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Open');
        $open = $tasks->taskCalled('Open')->assignmentIdentity();
        $plans = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release')
            ->withPlan('Release', fn (TestPlan $plan) => $plan->addPhase('Working'))
            ->withPhase('Working', fn (TestPhase $phase) => $phase->withTasks($open));
        $this->phase = $plans->phaseCalled('Working')->assignmentIdentity();
        $this->openTask = $open;
    }

    private function group(): AssignmentGroup
    {
        return AssignmentGroup::of($this->phase, [$this->openTask]);
    }

    /**
     * @return list<string>
     */
    private function holderIds(): array
    {
        return array_values(AssignmentRecord::query()->pluck('holder_id')->all());
    }
}
