<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Goals\Priority;
use App\Engine\Options\None;
use App\Engine\States\ActorState;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\Queue;

/**
 * Gives a test an agent with tasks, and calls its driver's hooks.
 */
trait CallsHooksWithTasks
{
    use SeedsAssignments;
    use SeedsInbox;

    /**
     * An agent that created a task and started it.
     */
    private function agentWithStartedTask(): Actor
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Fix the socket');

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        return $agent;
    }

    /**
     * Gives the agent a run in a turn, and keeps a notice from starting a real one.
     */
    private function putInTurn(Actor $agent): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->workInRun($agent, $this->openInbox('Turn', [$this->current()->actor(), $agent])->id);
    }

    /**
     * An open task the giver made for the holder.
     */
    private function taskFrom(Actor $giver, Actor $holder, string $title): TaskResource
    {
        $data = CreateTaskData::new(title: $title, brief: 'Do it well.', holder: $holder->actorId());

        return $this->asActor($giver, fn (): TaskResource => $this->dispatch(new CreateTaskCommand($data)));
    }

    /**
     * An open task the agent made for itself.
     */
    private function taskOf(Actor $agent, string $title, Priority $priority = Priority::Normal): TaskResource
    {
        $data = CreateTaskData::new(title: $title, brief: 'Do it well.', priority: $priority->value);

        return $this->asActor($agent, fn () => $this->dispatch(new CreateTaskCommand($data)));
    }

    /**
     * Completes the first task the agent has started.
     */
    private function finishStartedTaskOf(Actor $agent): void
    {
        $started = Task::query()->heldBy($agent->actorId())->startedLastFirst()->firstOrFail();

        $this->dispatch(new UpdateTaskCommand($started->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
    }

    /**
     * What the agent reads after it used a tool of the type; nothing for no lines.
     */
    private function linesAfter(Actor $agent, ToolType $type): string
    {
        return $this->callHook($agent, 'PostToolUse', $type)->context->getOrElse('');
    }

    /**
     * The agent asks to use a tool of the type.
     */
    private function requestTool(Actor $agent, ToolType $type): HookResponse
    {
        return $this->callHook($agent, 'PreToolUse', $type);
    }

    /**
     * Sends the hook of a tool of the type.
     *
     * @param  Actor  $agent
     * @param  string  $event
     * @param  ToolType  $type
     * @param  array<string, string>  $payload
     */
    private function callHook(Actor $agent, string $event, ToolType $type, array $payload = []): HookResponse
    {
        $call = new HookCall($event, $payload, $type, shellCall: None::create(), toolSummary: None::create());

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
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

    /**
     * Whether the agent has the state on its stack.
     *
     * @param  Actor  $agent
     * @param  class-string<ActorState>  $state
     * @return bool
     */
    private function isOnStackOf(Actor $agent, string $state): bool
    {
        return $this->app->make(KnownFrameReader::class)->holdersOf($state, [$agent->actorId()]) !== [];
    }
}
