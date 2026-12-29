<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanStatusReported;
use Domain\Plans\Models\Plan;
use Domain\Plans\States\PlansRootState;
use Domain\Plans\Support\WorkedPlanReader;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlansRootState::class)]
final class PlansRootStateTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsPlans;

    public function test_the_plan_of_the_task_an_agent_started_last_is_in_focus_whoever_made_it(): void
    {
        $this->actor();

        $maker = $this->agentActor();
        $worker = $this->agentActor();
        $first = $this->planWithTaskFor($maker, $worker, 'Paint the house');
        $second = $this->planWithTaskFor($maker, $worker, 'Mow the lawn');

        $this->startTask($second);
        $this->startTask($first);

        $this->assertSame('Paint the house', $this->focusedPlanOf($worker));

        $loose = CreateTaskData::new(title: 'Buy milk', brief: 'Two litres.');

        $this->startTask($this->asActor($worker, fn () => $this->dispatch(new CreateTaskCommand($loose))));

        $this->assertSame('Paint the house', $this->focusedPlanOf($worker));
    }

    public function test_an_agent_that_started_no_task_yet_has_the_started_plan_with_a_task_of_it(): void
    {
        $this->actor();

        $maker = $this->agentActor();
        $worker = $this->agentActor();
        $task = $this->planWithTaskFor($maker, $worker, 'Paint the house');

        $this->assertNull($this->focusedPlanOf($worker));

        $planId = Plan::query()->holdingTask($task->id)->sole()->id;

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::Started)));

        $this->assertSame('Paint the house', $this->focusedPlanOf($worker));
    }

    public function test_a_stale_approval_does_not_notify_the_owner(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $owner = $this->agentActor();
        $command = new CreatePlanCommand(CreatePlanData::new(title: 'Release train', brief: 'Prepare the release.'));
        $plan = $this->asActor($owner, fn () => $this->dispatch($command));
        $event = new PlanStatusReported($plan->id, $owner->actorId(), $owner->actorId(), PlanStatus::Approved);

        $this->dispatch(new ListenEventCommand($owner->actorId(), $event));

        Queue::assertNotPushed(StartWithNotice::class);

        $this->assertTrue($this->toolRequestOf($owner)->context->isEmpty());
    }

    public function test_the_worker_finishes_a_task_in_testing_and_the_plan_completes(): void
    {
        $this->actor();
        $worker = $this->agentActor();
        $task = $this->planWithTaskFor($this->agentActor(), $worker, 'Paint the house');
        $this->startTask($task);
        $testing = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Testing));
        $this->asActor($worker, fn (): TaskResource => $this->dispatch($testing));

        $stop = HookCall::ofHookType(HookType::StopRequested);
        $reminder = $this->dispatch(new ListenHookCommand($worker->actorId(), $stop));

        $this->assertSame(HookDecision::Deny, $reminder->decision);
        $this->assertStringContainsString('task:'.$task->id, $reminder->reason->getOrElse(''));
        $this->assertSame(PlanStatus::Started, Plan::query()->holdingTask($task->id)->sole()->status);

        $data = UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'The paint dried evenly.');
        $finish = new UpdateTaskCommand($task->id, $data);
        $done = $this->asActor($worker, fn (): TaskResource => $this->dispatch($finish));

        $this->assertSame(TaskStatus::Completed, $done->status);
        $this->assertSame('The paint dried evenly.', $done->outcome->get());
        $this->assertSame(PlanStatus::Completed, Plan::query()->holdingTask($task->id)->sole()->status);
    }

    public function test_an_edit_changes_nothing_and_the_plan_before_comes_back_when_the_one_in_focus_ends(): void
    {
        $this->actor();

        $maker = $this->agentActor();
        $worker = $this->agentActor();
        $first = $this->planWithTaskFor($maker, $worker, 'Paint the house');
        $second = $this->planWithTaskFor($maker, $worker, 'Mow the lawn');
        $third = $this->planWithTaskFor($maker, $worker, 'Feed the cat');

        foreach ([$third, $first, $second] as $task) {
            $this->startTask($task);
        }

        $this->changePlanOf($third, UpdatePlanData::new(brief: 'Twice a day.'));

        $this->assertSame('Mow the lawn', $this->focusedPlanOf($worker));

        $this->changePlanOf($second, UpdatePlanData::fromPlanStatus(PlanStatus::Cancelled));

        $this->assertSame('Paint the house', $this->focusedPlanOf($worker));
    }

    /**
     * A task for the worker in a plan of the maker that waits for its first task.
     */
    private function planWithTaskFor(Actor $maker, Actor $worker, string $title): TaskResource
    {
        $data = CreateTaskData::new(title: "Start: {$title}", brief: 'Do it well.', holder: $worker->actorId());

        $task = $this->asActor($maker, function () use ($data, $title): TaskResource {
            $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: $title, brief: 'All of it.')));
            $phase = CreatePhaseData::new(title: 'Build', goal: 'It stands.');
            $task = $this->dispatch(new CreateTaskCommand($data));
            $phaseId = $this->dispatch(new CreatePhaseCommand($plan->id, $phase))->id;

            $this->dispatch(new AddPhaseTaskCommand($plan->id, $phaseId, $task->id));

            return $task;
        });

        $this->approvePlan(Plan::query()->holdingTask($task->id)->sole()->id);

        return $task;
    }

    private function changePlanOf(TaskResource $task, UpdatePlanData $change): void
    {
        $this->dispatch(new UpdatePlanCommand(Plan::query()->holdingTask($task->id)->sole()->id, $change));
    }

    private function startTask(TaskResource $task): void
    {
        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
    }

    /**
     * The title of the plan the agent works on; null for an agent without one.
     */
    private function focusedPlanOf(Actor $agent): string|null
    {
        $plan = $this->app->make(WorkedPlanReader::class)->planOf($agent);

        return $plan->map(static fn (Plan $found): string => $found->title)->getOrElse(null);
    }
}
