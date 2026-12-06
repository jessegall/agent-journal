<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Exceptions\CrossProjectEdge;
use Domain\Plans\Commands\AddPhaseTasks\AddPhaseTasksCommand;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Exceptions\TaskAlreadyInAPhase;
use Domain\Plans\Models\Phase;
use Domain\Plans\Support\Plan\PlanStructureEditor;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Commands\CancelTask\CancelTaskCommand;
use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;

/**
 * Plans puts tasks into phases by id, after Tasks confirmed they exist and are of the phase's project.
 */
#[TestsCommand(AddPhaseTasksCommand::class)]
final class AddPhaseTasksTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The bus commits AddPhaseTasksCommand for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'plans',
        'phases',
        'projects',
        'phase_tasks',
        'tasks',
        'users',
        'number_groups',
        'shell_receipts',
        'task_runs',
        'agents',
        'agent_sessions',
        'agent_stacks',
        'assignments',
        'inboxes',
        'inbox_members',
    ];

    private PlanFixtureBuilder $plans;

    private TaskFixtureBuilder $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plans = $this->journal->owner()->fixtures(
            PlanFixtureBuilder::class,
        )->plan('Build')->withPlan('Build', fn (TestPlan $plan) => $plan
            ->addPhase('Read'));

        $this->tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('First')->task('Second');
    }

    public function test_tasks_join_a_phase_in_order_once_tasks_confirmed_them(): void
    {
        [$first, $second] = [
            $this->tasks->taskCalled('First'),
            $this->tasks->taskCalled('Second'),
        ];

        $this->journal->run(
            new AddPhaseTasksCommand($this->phaseId(), expectedRevision: 1, taskIds: [$second->id, $first->id]),
        );

        $this->plans->withPhase('Read', fn (TestPhase $phase) => $phase
            ->assertTask($second->assignmentIdentity(), 1)->assertTask($first->assignmentIdentity(), 2));
    }

    public function test_one_missing_task_refuses_the_whole_addition(): void
    {
        $real = $this->tasks->taskCalled('First')->id;

        $this->journal->assertRefused(
            TaskMissing::class,
            fn () => $this->journal->run(
                new AddPhaseTasksCommand($this->phaseId(), expectedRevision: 1, taskIds: [$real, TestId::of(999999)]),
            ),
        );

        $this->assertSame([], $this->plans->phaseCalled('Read')->taskIds());
    }

    public function test_a_task_of_another_project_is_refused_and_both_stay_as_they_were(): void
    {
        $this->journal->project('Shop');

        $elsewhere = Task::create(
            'Elsewhere',
            'Shop work.',
            $this->journal->ownerUser(),
            ProjectOwner::forProject($this->journal->projectCalled('Shop')->id),
        );

        $this->journal->assertRefused(
            CrossProjectEdge::class,
            fn () => $this->journal->run(
                new AddPhaseTasksCommand($this->phaseId(), expectedRevision: 1, taskIds: [$elsewhere->id]),
            ),
        );

        $this->assertSame([], $this->plans->phaseCalled('Read')->taskIds());
        $this->journal->run(
            new AddPhaseTasksCommand($this->phaseId(), expectedRevision: 1, taskIds: [$this->tasks->taskCalled('First')->id]),
        );
    }

    public function test_a_task_named_twice_is_refused_before_anything_is_written(): void
    {
        $task = $this->tasks->taskCalled('First')->id;

        $this->journal->assertRefused(
            TaskAlreadyInAPhase::class,
            fn () => $this->journal->run(
                new AddPhaseTasksCommand($this->phaseId(), expectedRevision: 1, taskIds: [$task, $task]),
            ),
            fn (TaskAlreadyInAPhase $refusal) => $this->assertEquals(TaskAlreadyInAPhase::forTask($task), $refusal),
        );

        $this->assertSame([], $this->plans->phaseCalled('Read')->taskIds());
    }

    public function test_placing_starting_finishing_and_cancelling_moves_the_phase_and_plan_tallies(): void
    {
        $plan = $this->plans()->createPlan('plan');
        $phase = Phase::create($plan, 'Work');
        [$first, $second, $third] = Task::factory()->count(3)->create()->all();
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->structure()->addTasksAtRevision($phase, $phase->revision, [$first->id, $second->id, $third->id]);

        $this->runCommand(new StartTaskCommand($first->id));
        $this->runCommand(new StartTaskCommand($second->id));
        $this->runCommand(new FinishTaskCommand($second->id, 1, 'Done.'));
        $this->runCommand(new CancelTaskCommand($third->id, 'Not needed.'));

        foreach ([
            $phase->refresh()->progress,
            $plan->refresh()->progress,
        ] as $progress) {
            $this->assertSame(
                ['total' => 3, 'finished' => 1, 'cancelled' => 1, 'started' => 1, 'blocked' => 0, 'unfinished' => 1],
                self::tallies($progress),
            );
        }

        $this->runCommand(new CancelTaskCommand($first->id, 'Dropped.'));

        $this->assertSame(
            ['total' => 3, 'finished' => 1, 'cancelled' => 2, 'started' => 0, 'blocked' => 0, 'unfinished' => 0],
            self::tallies($phase->refresh()->progress),
        );
    }

    private function phaseId(): string
    {
        return $this->plans->phaseCalled('Read')->id;
    }

    private function structure(): PlanStructureEditor
    {
        return $this->app->make(PlanStructureEditor::class);
    }

    /**
     * @return array<string, int>
     */
    private static function tallies(PlanProgress $progress): array
    {
        return [
            'total' => $progress->total,
            'finished' => $progress->finished,
            'cancelled' => $progress->cancelled,
            'started' => $progress->started,
            'blocked' => $progress->blocked,
            'unfinished' => $progress->unfinished(),
        ];
    }

    private function runCommand(object $command): void
    {
        $this->app->make(CommandBus::class)->run($command);
    }

    private function plans(): PlanFixtureBuilder
    {
        return $this->journal->fixtures(PlanFixtureBuilder::class);
    }
}
