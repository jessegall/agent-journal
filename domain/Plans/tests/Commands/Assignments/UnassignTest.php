<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands\Assignments;

use App\Assignments\AssignmentGroup;
use App\Assignments\Commands\Assign\AssignCommand;
use App\Assignments\Commands\Unassign\UnassignCommand;
use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * After a record's assignment is taken away, a retry of the first assign under the same key returns its first result.
 */
#[TestsCommand(UnassignCommand::class)]
final class UnassignTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'agents',
        'tasks',
        'inboxes',
        'inbox_members',
        'assignments',
        'shell_receipts',
        'agent_stacks',
        'plans',
        'phases',
        'phase_tasks',
        'number_groups',
    ];

    private AssigneeIdentity $builder;

    private RecordIdentity $phase;

    private RecordIdentity $openTask;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installInboxes();

        $this->journal->owner();
    }

    public function test_a_retry_with_the_same_key_returns_the_first_result_after_the_assignment_was_removed(): void
    {
        $agent = $this->journal->idleAgent('Builder', 'read-only-subagent')->agentCalled('Builder');
        $task = Task::factory()->create()->assignmentIdentity();
        $bus = $this->app->make(CommandBus::class);
        $this->app->make(RequestKey::class)->set('assign-the-builder');
        $first = $bus->run(new AssignCommand($agent->assigneeIdentity(), $task))->get();
        $this->app->make(RequestKey::class)->set('unassign-the-builder');
        $bus->run(new UnassignCommand($first->outcomes[0]->current->reference, $task));

        $this->app->make(RequestKey::class)->set('assign-the-builder');
        $retry = $bus->run(new AssignCommand($agent->assigneeIdentity(), $task))->get();

        $this->assertEquals($first, $retry);
        $this->assertSame(0, AssignmentRecord::query()->forRecord($task)->count());
    }

    public function test_the_root_and_its_records_lose_their_holder_together(): void
    {
        $this->seedPhase();
        $given = $this->journal->run(new AssignCommand($this->builder, $this->group()))->get();
        $root = $given->outcomes[0]->current->reference;

        $this->journal->run(new UnassignCommand($root, $this->group()));

        $this->assertSame([], $this->holderIds());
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
