<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Resources\PlanResource;
use Domain\Plans\Tests\Support\PlanAssertableJournal;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\Refused;

#[TestSubject(UpdatePlanCommand::class)]
final class UpdatePlanTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsInbox;
    use SeedsPlans;
    use SeedsTasks;
    use StartsPlans;

    private const string TITLE = 'Ship it';

    public function test_an_ended_plan_stays_ended(): void
    {
        $plan = $this->plan();
        $completed = new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Completed));
        $happening = new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Started));

        $this->journal->dispatched([
            $completed,
            new Refused($happening, PlanRefused::class),
        ], function (PlanAssertableJournal $journal) use ($plan): void {
            $journal->assertPlanHasStatus($plan->id, PlanStatus::Completed)
                ->assertRaised(PlanCompleted::class, times: 1);
        });
    }

    public function test_only_a_user_approves_a_plan_and_only_once_it_was_handed_over(): void
    {
        $plan = $this->plan();
        $user = $this->current()->actor();
        $ready = new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::AwaitingApproval));
        $approve = new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Approved));
        $rename = new UpdatePlanCommand($plan->id, UpdatePlanData::new(title: 'Ship later'));

        $this->assertThrows(fn () => $this->dispatch($approve), PlanRefused::class);

        $this->dispatch($ready);

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch($approve)),
            PlanRefused::class,
            __('plans.refused.only_users_approve', ['number' => $plan->number]),
        );

        $this->assertThrows(fn () => $this->dispatch($rename), PlanRefused::class);

        $this->assertSame(PlanStatus::Approved, $this->asActor($user, fn () => $this->dispatch($approve))->status);
    }

    public function test_a_task_waits_for_the_approval_of_its_plan_and_then_starts_the_plan(): void
    {
        $plan = $this->plan();
        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $this->phaseOf($plan)->id, $task->id));

        $start = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->assertThrows(fn () => $this->dispatch($start), TaskRefused::class);

        $this->approvePlan($plan->id);
        $this->dispatch($start);

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => PlanStatus::Started->value,
        ]);
    }

    public function test_approval_queues_a_hand_out_of_the_tasks_it_held(): void
    {
        $plan = $this->plan();
        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $this->phaseOf($plan)->id, $task->id));

        Queue::fake([HandOutTasks::class, StartWithNotice::class]);

        $this->approvePlan($plan->id);

        Queue::assertPushed(HandOutTasks::class);
    }

    public function test_approval_queues_a_turn_and_reaches_the_agents_next_tool_once(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Release', $user, $agent);
        $plan = $this->planOf($agent);

        Queue::fake([StartWithNotice::class]);

        $this->approvePlan($plan->id);

        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Approved)));

        Queue::assertPushed(StartWithNotice::class, 1);
        Queue::assertPushed(StartWithNotice::class, fn (StartWithNotice $job): bool => $job->inboxId === $inbox->id);

        $line = __('plans.prompts.approved', ['number' => $plan->number]);

        $this->assertStringContainsString($line, $this->toolRequestOf($agent)->context->getOrElse(''));
        $this->assertStringNotContainsString($line, $this->toolRequestOf($agent)->context->getOrElse(''));
    }

    public function test_another_actor_starting_the_plan_signals_a_waiting_driver(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $plan = $this->planOf($agent);

        $this->approvePlan($plan->id);
        $this->toolRequestOf($agent);

        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Started)));

        $call = HookCall::ofHookType(HookType::WakeRequested);
        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame(JournalPrompt::of(__('agents.prompts.news_waiting')), $response->context->getOrElse(''));

        $line = __('plans.prompts.started', ['number' => $plan->number]);

        $this->assertStringContainsString($line, $this->toolRequestOf($agent)->context->getOrElse(''));
    }

    public function test_an_agent_starting_its_first_task_gets_no_start_notice_for_its_own_plan(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $plan = $this->planOf($agent);

        $task = $this->asActor($agent, fn (): TaskResource => $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')),
        ));

        $phase = $this->phaseOf($plan);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
        $this->approvePlan($plan->id);
        $this->toolRequestOf($agent);

        $start = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->asActor($agent, fn () => $this->dispatch($start));

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => PlanStatus::Started->value,
        ]);

        $call = HookCall::ofHookType(HookType::WakeRequested);
        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertTrue($response->context->isEmpty());
    }

    /**
     * A draft plan owned by the given actor.
     */
    private function planOf(Actor $actor): PlanResource
    {
        $command = new CreatePlanCommand(CreatePlanData::new(title: self::TITLE, brief: 'Release 6.'));

        return $this->asActor($actor, fn (): PlanResource => $this->dispatch($command));
    }

    /**
     * @return PlanResource
     */
    private function plan(): PlanResource
    {
        return $this->planOf($this->actor());
    }
}
