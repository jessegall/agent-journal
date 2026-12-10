<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Decisions\StateReplyDecision;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Events\TaskLogged;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\States\StartPayloads\TaskLogStart;

/**
 * The agent owes a log line on the task it works on: it may use a few more tools, and then only reads and the
 * journal's own tools, until it logs on the task. It finishes the moment it receives the task logged.
 *
 * @deprecated
 */
#[StateType('tasks.log_due', schemaVersion: 1)]
final class LogDueState extends AgentState implements FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    /**
     * The tool uses left before other work is refused.
     */
    public const int TOOL_USE_LIMIT = 5;

    private int $toolUses = 0;

    private bool $isLogged = false;

    private readonly string $taskId;

    private readonly int $number;

    public function __construct(TaskLogStart $start)
    {
        $this->taskId = $start->taskId;
        $this->number = $start->number;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->taskId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Task::linkType(), $this->taskId);
    }

    public function isFinished(): bool
    {
        return $this->isLogged;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->isLogged;
    }

    public function instruction(): AgentText
    {
        return $this->reason();
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof TaskEvent || $event->taskId === $this->taskId;
    }

    // ----------[ Hooks ]----------

    public function onShellCommandRequested(ShellCommandRequested $input): StateReplyDecision
    {
        if ($input->command->readsOnly()) {
            return StateReplyDecision::delegate();
        }

        return $this->workDecision();
    }

    public function onToolRequested(ToolRequested $input): StateReplyDecision
    {
        return $this->workDecision();
    }

    public function onFileEditRequested(FileEditRequested $input): StateReplyDecision
    {
        return $this->workDecision();
    }

    public function onToolFinished(ToolFinished $input): StateReplyDecision
    {
        $this->toolUses++;

        return StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    public function onTaskLogged(TaskLogged $event): void
    {
        $this->isLogged = true;
    }

    // ----------[ Internals ]----------

    /**
     * Work passes while the budget lasts and is refused with the instruction to log once it is spent.
     */
    private function workDecision(): StateReplyDecision
    {
        if ($this->toolUses >= self::TOOL_USE_LIMIT) {
            return StateReplyDecision::deny($this->reason());
        }

        return StateReplyDecision::delegate();
    }

    private function reason(): AgentText
    {
        return AgentText::of('tasks.log_due', ['task' => $this->number]);
    }
}
