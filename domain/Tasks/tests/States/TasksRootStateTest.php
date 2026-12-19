<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\States\TasksRootState;

#[StateTest(TasksRootState::class)]
final class TasksRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_stop_with_a_task_started_is_refused_once_and_then_passes(): void
    {
        $agent = $this->agentWithStartedTask();

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
        $passed = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
    }

    public function test_a_stop_with_no_task_started_passes(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->assertNotSame(HookDecision::Deny, $response->decision);
    }

    /**
     * An agent that created a task and started it.
     */
    private function agentWithStartedTask(): Actor
    {
        $this->actor();

        $agent = $this->agentActor();
        $actor = $this->domain(ActorsApi::class)->findOrFail($agent->actorId());
        $tasks = $this->domain(TasksApi::class);

        $task = $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
            ),
        );

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(status: TaskStatus::Started)));

        return $actor;
    }

    /**
     * A stop hook call, sent again right after a refused stop when the flag says so.
     */
    private function stopCall(bool $isAfterRefusal): HookCall
    {
        return new HookCall(
            'Stop',
            ['stop_hook_active' => $isAfterRefusal],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );
    }
}
