<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Goals\Priority;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Closure;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanTaskGuard;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TaskFilters;
use Domain\Tasks\TaskWaitWords;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanTaskGuard::class)]
final class PlanTaskGuardTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_a_free_task_after_more_than_a_page_of_held_tasks_is_offered_and_started(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $held = $this->heldTaskOf($agent, 'First held task');
        $plan = Plan::query()->sole();
        $phase = $plan->phases()->sole();
        $heldIds = [$held->id];

        for ($number = 1; $number <= 50; $number++) {
            $task = $this->taskOf($agent, "Held task {$number}", Priority::High);

            $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

            $heldIds[] = $task->id;
        }

        $guard = app(PlanTaskGuard::class);
        $one = $this->queriesOn('plans', fn (): array => $guard->heldIds([$held->id]));
        $many = $this->queriesOn('plans', fn (): array => $guard->heldIds(array_slice($heldIds, 0, 50)));

        $this->assertCount(1, $one);
        $this->assertCount(count($one), $many);
        $this->assertCount(50, $guard->heldIds(array_slice($heldIds, 0, 50)));

        $free = $this->taskOf($agent, 'Free task');
        $refusal = $this->hookOf($agent, 'Stop')->reason->getOrElse('');

        $this->assertStringContainsString($free->id, $refusal);
        $this->assertStringNotContainsString($held->id, $refusal);

        $this->workInRun($agent, 'turn');
        $first = $this->taskOf($agent, 'Task to finish');

        $this->moveTo($first, TaskStatus::Started);
        $this->moveTo($first, TaskStatus::Completed);

        $notice = $this->toolRequestOf($agent)->context->getOrElse('');

        $this->assertStringContainsString($free->id, $notice);

        $handedOut = $this->hookOf($agent, 'PostToolUse')->context->getOrElse('');

        $this->assertStringContainsString($free->id, $handedOut);
        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($free->id)->status);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($held->id)->status);
    }

    public function test_why_fifty_tasks_of_an_unapproved_plan_wait_is_read_with_the_queries_of_one(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $ids = [$this->heldTaskOf($agent, 'First held task')->id];
        $plan = Plan::query()->sole();
        $phase = $plan->phases()->sole();

        for ($number = 1; $number < 50; $number++) {
            $task = $this->taskOf($agent, "Held task {$number}", Priority::High);

            $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

            $ids[] = $task->id;
        }

        $one = $this->tablesAskedBy(fn (): array => $this->waitWordsOf([$ids[0]]));
        $fifty = $this->tablesAskedBy(fn (): array => $this->waitWordsOf($ids));
        $line = __('plans.task_wait.line', ['number' => $plan->number]);

        $this->assertSame($one, $fifty);
        $this->assertSame([[$line]], array_values(array_unique($this->waitWordsOf($ids), SORT_REGULAR)));
    }

    public function test_stop_notice_and_start_name_the_free_task_and_never_one_of_an_unapproved_plan(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $held = $this->heldTaskOf($agent, 'Ship the release');
        $free = $this->taskOf($agent, 'Write the docs');

        $refusal = $this->hookOf($agent, 'Stop')->reason->getOrElse('');

        $this->assertStringContainsString($free->id, $refusal);
        $this->assertStringNotContainsString($held->id, $refusal);

        $this->workInRun($agent, 'turn');

        $first = $this->taskOf($agent, 'Fix the socket');

        $this->moveTo($first, TaskStatus::Started);
        $this->moveTo($first, TaskStatus::Completed);

        $notice = $this->toolRequestOf($agent)->context->getOrElse('');

        $this->assertStringContainsString($free->id, $notice);
        $this->assertStringNotContainsString($held->id, $notice);

        $handedOut = $this->hookOf($agent, 'PostToolUse')->context->getOrElse('');

        $this->assertStringContainsString($free->id, $handedOut);
        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($free->id)->status);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($held->id)->status);
    }

    public function test_an_agent_with_only_tasks_of_an_unapproved_plan_gets_no_notice_and_may_stop(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $first = $this->taskOf($agent, 'Fix the socket');
        $held = $this->heldTaskOf($agent, 'Ship the release');

        $this->moveTo($first, TaskStatus::Started);
        $this->moveTo($first, TaskStatus::Completed);

        Queue::assertNotPushed(StartWithNotice::class);

        $wake = $this->dispatch(
            new ListenHookCommand($agent->actorId(), HookCall::ofHookType(HookType::WakeRequested)),
        );

        $this->assertTrue($wake->context->isEmpty());
        $this->assertTrue($this->hookOf($agent, 'Stop')->reason->isEmpty());
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($held->id)->status);
    }

    public function test_a_task_of_a_plan_that_awaits_approval_is_not_handed_out(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $held = $this->heldTaskOf($agent, 'Ship the release');
        $planId = Plan::query()->sole()->id;

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::AwaitingApproval)));

        $this->assertNotHandedOut($agent, $held);
    }

    public function test_an_agent_marks_an_unstarted_task_done_only_once_its_plan_is_approved(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $held = $this->heldTaskOf($agent, 'Ship the release');
        $planId = Plan::query()->sole()->id;

        $this->assertThrows(fn () => $this->completeAs($agent, $held), TaskRefused::class);

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::AwaitingApproval)));

        $this->assertThrows(fn () => $this->completeAs($agent, $held), TaskRefused::class);

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::Approved)));

        $this->assertSame(TaskStatus::Completed, $this->completeAs($agent, $held)->status);
    }

    public function test_a_user_and_work_that_began_before_the_plan_are_not_kept_from_done(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $ofUser = $this->heldTaskOf($agent, 'Ship the release');
        $begun = $this->taskOf($agent, 'Fix the socket');
        $plan = Plan::query()->sole();

        $this->moveTo($begun, TaskStatus::Started);
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $plan->phases()->sole()->id, $begun->id));
        $this->moveTo($ofUser, TaskStatus::Completed);

        $this->assertSame(TaskStatus::Completed, Task::query()->findOrFail($ofUser->id)->status);
        $this->assertSame(TaskStatus::Completed, $this->completeAs($agent, $begun)->status);
    }

    /**
     * @param  Closure(Plan, string): Command  $removal  the command that takes the task with the id out of the plan
     */
    #[DataProvider('removals')]
    public function test_a_task_that_leaves_an_unapproved_plan_waits_until_somebody_starts_it(Closure $removal): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->heldTaskOf($agent, 'Ship the release');

        $this->dispatch($removal(Plan::query()->sole(), $task->id));

        $context = $this->assertNotHandedOut($agent, $task);

        $this->assertStringContainsString(trans_choice('tasks.prompts.left_to_choice', 1), $context);

        $this->moveTo($task, TaskStatus::Started);

        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($task->id)->status);
        $this->assertSame(TaskStart::ByItself, Task::query()->findOrFail($task->id)->start);
    }

    /**
     * The ways a task leaves a plan.
     *
     * @return array<string, array{Closure(Plan, string): Command}>
     */
    public static function removals(): array
    {
        return [
            'taken out' => [
                static fn (Plan $plan, string $taskId): Command => new RemovePlanTaskCommand($plan->id, $taskId),
            ],
            'its phase deleted' => [
                static fn (Plan $plan): Command => new DeletePhaseCommand($plan->id, $plan->phases()->sole()->id),
            ],
            'its plan deleted' => [static fn (Plan $plan): Command => new DeletePlanCommand($plan->id)],
            'its plan cancelled' => [
                static fn (Plan $plan): Command => new UpdatePlanCommand(
                    $plan->id,
                    UpdatePlanData::fromPlanStatus(PlanStatus::Cancelled),
                ),
            ],
        ];
    }

    public function test_a_task_put_back_in_a_plan_starts_by_itself_once_the_plan_is_approved(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->heldTaskOf($agent, 'Ship the release');
        $plan = Plan::query()->sole();

        $this->dispatch(new RemovePlanTaskCommand($plan->id, $task->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $plan->phases()->sole()->id, $task->id));

        $this->assertNotHandedOut($agent, $task);

        foreach ([PlanStatus::AwaitingApproval, PlanStatus::Approved] as $status) {
            $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus($status)));
        }

        $this->contextAfterOneEnds($agent);

        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($task->id)->status);
    }

    /**
     * Has the agent end another task and asserts that this one is not started for it; gives what the agent was told.
     */
    private function assertNotHandedOut(Actor $agent, TaskResource $task): string
    {
        $context = $this->contextAfterOneEnds($agent);

        $this->assertStringNotContainsString($task->id, $context);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($task->id)->status);

        return $context;
    }

    /**
     * What the agent is told at its next tool once another task of it ended.
     */
    private function contextAfterOneEnds(Actor $agent): string
    {
        Queue::fake([StartWithNotice::class]);
        $this->workInRun($agent, 'turn');

        $first = $this->taskOf($agent, 'Fix the socket');

        $this->moveTo($first, TaskStatus::Started);
        $this->moveTo($first, TaskStatus::Completed);

        return $this->hookOf($agent, 'PostToolUse')->context->getOrElse('');
    }

    /**
     * Why each of the tasks waits.
     *
     * @param  list<string>  $taskIds
     * @return array<string, list<string>>
     */
    private function waitWordsOf(array $taskIds): array
    {
        $words = $this->app->make(TaskWaitWords::class);
        $filters = TaskFilters::all()->only($taskIds);

        return $this->domain(TasksApi::class)->findMany($filters, $words)->all();
    }

    /**
     * An open task of the agent with the highest priority, in a plan nobody approved yet.
     */
    private function heldTaskOf(Actor $agent, string $title): TaskResource
    {
        $task = $this->taskOf($agent, $title, Priority::High);
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Release 6', brief: 'All of it.')));

        $phase = $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        return $task;
    }

    /**
     * An open task of the agent.
     */
    private function taskOf(Actor $agent, string $title, Priority $priority = Priority::Normal): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: $title, priority: $priority->value));

        return $this->asActor($agent, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * Has the agent mark the task done.
     */
    private function completeAs(Actor $agent, TaskResource $task): TaskResource
    {
        $command = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));

        return $this->asActor($agent, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * Has the user put the task in the status.
     */
    private function moveTo(TaskResource $task, TaskStatus $status): void
    {
        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus($status)));
    }

    /**
     * What the agent is answered at the hook of its driver.
     */
    private function hookOf(Actor $agent, string $event): HookResponse
    {
        $call = new HookCall($event, [], $event === 'Stop' ? ToolType::Other : ToolType::Journal);

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
