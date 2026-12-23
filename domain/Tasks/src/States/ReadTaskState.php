<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Concerns\CountsToolUses;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskHolderChanged;
use Domain\Tasks\Events\TaskRead;
use Domain\Tasks\Events\TaskUpdated;
use Generator;
use Override;

/**
 * Holds an agent's tools after a few uses until it read the task the journal gave it; it leaves once the task is read,
 * is no longer started or goes to another, and a next task takes its place.
 */
#[State(AgentActorType::class, 'tasks.read', uniqueBy: new Some([]))]
final class ReadTaskState extends ActorState implements ToolUseCounter
{
    use CountsToolUses;

    /**
     * From how few tool uses left the agent is reminded of the task.
     */
    private const int REMINDER_USES = 2;

    /**
     * The id of the task to read; empty once nothing is left to read.
     */
    public string $taskId = '';

    public function __construct(private readonly Settings $settings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        return [new ToolUseCountdown($this, $this->limit(), __('tasks.prompts.read_first', ['task' => $this->taskId]))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->taskId = $incoming->taskId;

            $this->restartToolUses();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return ! $this->isCounting();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->taskId !== '';
    }

    // ----------[ Hooks ]----------

    /**
     * Reminds the agent of the task when it has two or fewer tool uses left.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        $usesLeft = max(0, $this->limit() - $this->toolUses);

        if ($this->isRunningOut($usesLeft) && $this->startsNewCount()) {
            yield new ContextLine(__('tasks.prompts.read_uses_left', [
                'task' => $this->taskId,
                'left' => $usesLeft,
            ]));
        }
    }

    // ----------[ Events ]----------

    /**
     * Lets go of the task once the agent read it.
     *
     * @param  TaskRead  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onTaskRead(TaskRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->forget($event->taskId);
        }

        return [];
    }

    /**
     * Lets go of the task when it is no longer started.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($event->status->isNot(TaskStatus::Started)) {
            $this->forget($event->taskId);
        }

        return [];
    }

    /**
     * Lets go of a task that went to another.
     *
     * @param  TaskHolderChanged  $event
     * @return list<never>
     */
    #[ForActor('previousHolderId')]
    public function onTaskHolderChanged(TaskHolderChanged $event): array
    {
        $this->forget($event->taskId);

        return [];
    }

    /**
     * Lets go of a task that was deleted.
     *
     * @param  TaskDeleted  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskDeleted(TaskDeleted $event): array
    {
        $this->forget($event->taskId);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether so few tool uses are left that the agent gets a reminder of its task.
     */
    private function isRunningOut(int $usesLeft): bool
    {
        return $this->isCounting() && $usesLeft <= self::REMINDER_USES;
    }

    /**
     * How many tools the agent may use before it has to read the task.
     */
    private function limit(): int
    {
        return $this->settings->numberOf(TasksRootState::TOOL_USES_BEFORE_READING);
    }

    /**
     * Lets go of the task when it is the one to read.
     */
    private function forget(string $taskId): void
    {
        if ($this->taskId === $taskId) {
            $this->taskId = '';
        }
    }
}
