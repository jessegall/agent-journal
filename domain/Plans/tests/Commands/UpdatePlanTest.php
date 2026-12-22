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
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdatePlanCommand::class)]
final class UpdatePlanTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsPlans;

    /**
     * The sample ship it.
     */
    private const string SAMPLE_SHIP_IT = 'Ship it';

    public function test_an_ended_plan_stays_ended(): void
    {
        $plan = $this->plan();
        $actor = $this->actor()->actorId();

        $this->recordEvents();

        $done = $this->dispatch(
            new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Completed)),
        );

        $restart = new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Started));

        $this->assertSame([self::SAMPLE_SHIP_IT, PlanStatus::Completed], [$done->title, $done->status]);
        $this->assertRaised(PlanCompleted::class);
        $this->assertThrows(fn () => $this->dispatch($restart), PlanRefused::class);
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

        $this->assertDatabaseHas('plans', ['id' => $plan->id, 'status' => PlanStatus::Started->value]);
    }

    public function test_approval_queues_a_turn_and_reaches_the_agents_next_tool_once(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->domain(InboxesApi::class)->create('Release', $user, $agent);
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

        $this->assertDatabaseHas('plans', ['id' => $plan->id, 'status' => PlanStatus::Started->value]);
        $call = HookCall::ofHookType(HookType::WakeRequested);
        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
        $this->assertTrue($response->context->isEmpty());
    }

    /**
     * A draft plan owned by the given actor.
     */
    private function planOf(Actor $actor): PlanResource
    {
        $command = new CreatePlanCommand(CreatePlanData::new(title: self::SAMPLE_SHIP_IT, brief: 'Release 6.'));

        return $this->asActor($actor, fn (): PlanResource => $this->dispatch($command));
    }

    /**
     * @return PlanResource
     */
    private function plan(): PlanResource
    {
        return $this->planOf($this->actor());
    }

    /**
     * @return PhaseResource
     */
    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }

    /**
     * @return TaskResource
     */
    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }
}
