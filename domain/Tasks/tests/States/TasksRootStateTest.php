<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\TasksStore;
use PhpOption\None;

#[Tests(TasksRootState::class)]
final class TasksRootStateTest extends EngineTestCase
{
    public function test_a_stop_with_a_task_started_is_refused_once_and_then_passes(): void
    {
        $agent = $this->agentWithStartedTask();

        $refused = $this->dispatch(new ListenHookCommand($agent->getKey(), $this->stopCall(false)));
        $passed = $this->dispatch(new ListenHookCommand($agent->getKey(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
    }

    public function test_a_stop_with_no_task_started_passes(): void
    {
        $this->actor();
        $agent = $this->domain(ActorsStore::class)->create(KeyedActor::fresh());

        $answer = $this->dispatch(new ListenHookCommand($agent->id, $this->stopCall(false)));

        $this->assertNotSame(HookDecision::Deny, $answer->decision);
    }

    /**
     * An agent that created a task and started it.
     */
    private function agentWithStartedTask(): Actor
    {
        $this->actor();
        $agent = $this->domain(ActorsStore::class)->create(KeyedActor::fresh());
        $actor = new KeyedActor($agent->id);
        $tasks = $this->domain(TasksStore::class);
        $task = $tasks->create($actor, new CreateTaskData('Fix the socket', 'It drops.'));
        $tasks->update($actor, $task->id, new UpdateTaskData(status: TaskStatus::Started));

        return $actor;
    }

    /**
     * A stop hook call, sent again right after a refused stop when the flag says so.
     */
    private function stopCall(bool $isAfterRefusal): HookCall
    {
        return new HookCall('Stop', '', None::create(), ['stop_hook_active' => $isAfterRefusal], ToolType::Other, None::create());
    }
}
