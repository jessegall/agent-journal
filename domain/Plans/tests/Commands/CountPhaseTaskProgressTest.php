<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\AddPhaseTasks\AddPhaseTasksCommand;
use Domain\Plans\Commands\CountPhaseTaskProgress\CountPhaseTaskProgressCommand;
use Domain\Plans\Models\Phase;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A task's move between states counts in the phase holding it and in its plan; a task in no phase counts nowhere.
 */
#[TestsCommand(CountPhaseTaskProgressCommand::class)]
final class CountPhaseTaskProgressTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'plans',
        'phases',
        'projects',
        'phase_tasks',
        'tasks',
        'users',
        'number_groups',
        'shell_receipts',
    ];

    public function test_a_move_counts_in_the_phase_and_its_plan(): void
    {
        $this->journal->owner();
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)->createPlan('plan');
        $phase = Phase::create($plan, 'Work');
        $task = Task::factory()->create();
        $this->journal->asOwner(new AddPhaseTasksCommand($phase->id, [$task->id], $phase->revision));

        $this->journal->asSystem(new CountPhaseTaskProgressCommand($task->id, TaskStatus::Open, TaskStatus::Started));

        $this->assertSame([1, 1], [$phase->refresh()->progress->started, $plan->refresh()->progress->started]);
    }

    public function test_a_task_in_no_phase_counts_nowhere(): void
    {
        $this->journal->owner();
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)->createPlan('plan');
        $task = Task::factory()->create();

        $this->journal->asSystem(new CountPhaseTaskProgressCommand($task->id, TaskStatus::Open, TaskStatus::Started));

        $this->assertSame(0, $plan->refresh()->progress->started);
    }
}
