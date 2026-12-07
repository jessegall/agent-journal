<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Access\AccessConfiguration;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Assignments\Commands\AssignRecord\AssignRecordCommand;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandInputInvalid;
use App\Bus\RequestKey;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use Domain\Plans\Commands\CancelPlan\CancelPlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A plan is cancelled with its reason and keeps every task and assignment as they were; a reason past its limit and
 * a plan no longer in the state the caller saw are refused.
 */
#[TestsCommand(CancelPlanCommand::class)]
final class CancelPlanTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'plans',
        'phases',
        'phase_tasks',
        'tasks',
        'assignments',
        'agents',
        'shell_receipts',
    ];

    private User $owner;

    private PlanFixtureBuilder $plans;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->journal->owner()->ownerUser();
        $this->plans = $this->journal->fixtures(PlanFixtureBuilder::class);

        $this->journal->observeEvents(
            AccessConfiguration::class,
            CurrentActorSetter::class,
            PlanStarted::class,
            PlanFinished::class,
            PlanCancelled::class,
        );
    }

    public function test_cancelling_keeps_every_task_and_assignment(): void
    {
        $plan = $this->startedPlan([TaskStatus::Open, TaskStatus::Started]);

        $owner = new AssigneeIdentity(User::storedType(), $this->owner->id);
        $this->app->make(RequestKey::class)->set((string) Str::ulid());
        $this->bus()->run(new AssignRecordCommand($plan->assignmentIdentity(), $owner));

        $assignments = AssignmentRecord::query()->withoutGlobalScopes()->count();

        $this->bus()->run(new CancelPlanCommand($plan->id, 1, 'Superseded.'));

        $this->assertSame(
            [PlanStatus::Cancelled, 'Superseded.'],
            [$plan->fresh()?->status, $plan->fresh()?->cancel_reason],
        );

        $taskIds = $plan->taskIds();
        $task = Task::query()->whereKey($taskIds)->orderBy('number')->pluck('status');

        $this->assertSame(
            [TaskStatus::Open, TaskStatus::Started],
            $task->all(),
        );

        $assignmentRecord = AssignmentRecord::query()->withoutGlobalScopes()->count();
        $this->assertSame($assignments, $assignmentRecord);
        $this->journal->assertEventCount(PlanCancelled::class, 1);
    }

    public function test_a_long_reason_and_a_state_that_moved_on_are_refused(): void
    {
        $plan = $this->startedPlan([TaskStatus::Open]);

        $this->assertThrows(
            fn () => $this->bus()->run(
                new CancelPlanCommand($plan->id, 1, str_repeat('é', Plan::NOTE_CHARACTER_LIMIT + 1)),
            ),
            CommandInputInvalid::class,
            'reason:',
        );

        $this->assertThrows(
            fn () => $this->bus()->run(new CancelPlanCommand($plan->id, 1, 'Not needed.', PlanStatus::Planned)),
            PlanRevisionChanged::class,
        );

        $this->assertSame(PlanStatus::Started, $plan->fresh()?->status);
    }

    /**
     * @param  list<TaskStatus>  $states
     */
    private function startedPlan(array $states): Plan
    {
        $tasks = array_map(fn (TaskStatus $status) => $this->taskIn($status)->assignmentIdentity(), $states);

        return $this->plans->startedPlan('Release')->withPlan('Release', fn (TestPlan $plan) => $plan
            ->addPhase('Work'))->withPhase('Work', fn (TestPhase $phase) => $phase
            ->withTasks(...$tasks))->planCalled('Release');
    }

    private function taskIn(TaskStatus $status): Task
    {
        $task = Task::factory()->create();

        match ($status) {
            TaskStatus::Started => $task->start(ActorReference::system()),
            TaskStatus::Blocked => self::block($task),
            TaskStatus::Finished => $task->finish('Done.'),
            TaskStatus::Cancelled => $task->cancel('Not needed.'),
            TaskStatus::Open => null,
        };

        return $task;
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }

    /**
     * Blocks the task as an agent does: it is started first, as only a started task blocks.
     */
    private static function block(Task $task): void
    {
        $task->start(ActorReference::system());
        $task->block('Waits.');
    }
}
