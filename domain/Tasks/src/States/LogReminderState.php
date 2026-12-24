<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Models\Task;
use Generator;
use Override;

/**
 * Counts the edits an agent and its driver's subagents make without a log line: it reminds them after enough of them, and
 * holds their edits when they go on without one. It leaves once each count is back at nothing.
 */
#[State(AgentActorType::class, 'tasks.log', uniqueBy: new Some([]))]
final class LogReminderState extends ActorState
{
    /**
     * How many edits an agent can still make once it was reminded of a log line.
     */
    private const int EDITS_AFTER_ASKING = 10;

    /**
     * The name of the journal tool a task's log line is written with, as a driver ends the name of its call.
     */
    private const string LOG_TOOL = 'task_logs_create';

    /**
     * The edits the agent made since the last log line or change of a task of its own.
     */
    public int $edits = 0;

    /**
     * The edits each subagent the agent's driver runs made since its last log line, by the driver's id of it.
     *
     * @var array<string, int>
     */
    public array $subagentEdits = [];

    public function __construct(
        private readonly Settings $settings,
        private readonly WorkingProjectReader $projects,
        private readonly AgentsApi $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->edits === 0 && $this->subagentEdits === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Holds an edit when the agent was reminded of a log line and went on without writing one.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        foreach ($call->subagentId() as $subagentId) {
            yield from $this->holdSubagentEdit($call, $subagentId);

            return;
        }

        if (
            $call->toolType->isNot(ToolType::Write)
            || $this->edits < $this->editsBeforeLog() + self::EDITS_AFTER_ASKING
        ) {
            return;
        }

        foreach ($this->taskInHand() as $task) {
            yield StateResponse::deny(__('tasks.prompts.log_before_edit', ['task' => $task->nameForAgents()]));

            return;
        }
    }

    /**
     * Counts an edit, and reminds the agent or the subagent of a log line after enough of them.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        foreach ($call->subagentId() as $subagentId) {
            yield from $this->countSubagentEdit($call, $subagentId);

            return;
        }

        if ($call->toolType->is(ToolType::Write)) {
            $this->edits++;

            yield from $this->remindToLog();
        }
    }

    // ----------[ Events ]----------

    /**
     * Starts the count of edits again once a task of the agent got a log line.
     *
     * @param  TaskLogCreated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskLogCreated(TaskLogCreated $event): array
    {
        $this->forgetEditsOf($event->holderId);

        return [];
    }

    /**
     * Starts the count of edits again once a task of the agent changed.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskUpdated(TaskUpdated $event): array
    {
        $this->forgetEditsOf($event->holderId);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Starts the count of edits again when the holder of the task is this agent.
     *
     * @param  Option<string>  $holderId
     */
    private function forgetEditsOf(Option $holderId = new None()): void
    {
        if ($holderId->select($this->actorId)->isDefined()) {
            $this->edits = 0;
        }
    }

    /**
     * Holds an edit of the subagent when it was reminded of a log line and went on without writing one.
     *
     * @param  HookCall  $call
     * @param  string  $subagentId
     * @return Generator<mixed, StateResponse>
     */
    private function holdSubagentEdit(HookCall $call, string $subagentId): Generator
    {
        $edits = Option::fromArraysValue($this->subagentEdits, $subagentId);

        foreach ($edits as $count) {
            if ($call->toolType->is(ToolType::Write) && $count >= $this->editsBeforeLog() + self::EDITS_AFTER_ASKING) {
                yield StateResponse::deny(__('tasks.prompts.subagent_log_before_edit'));
            }
        }
    }

    /**
     * Counts an edit of the subagent and reminds it of a log line after enough of them; its log line starts the count
     * again.
     *
     * @param  HookCall  $call
     * @param  string  $subagentId
     * @return Generator<mixed, ContextLine>
     */
    private function countSubagentEdit(HookCall $call, string $subagentId): Generator
    {
        foreach ($call->toolName as $toolName) {
            if (str_ends_with($toolName, self::LOG_TOOL)) {
                unset($this->subagentEdits[$subagentId]);

                return;
            }
        }

        if ($call->toolType->isNot(ToolType::Write)) {
            return;
        }

        $this->subagentEdits[$subagentId] ??= 0;

        $edits = ++$this->subagentEdits[$subagentId];

        if ($edits === $this->editsBeforeLog()) {
            yield new ContextLine(__('tasks.prompts.subagent_log_now', ['count' => $edits]));
        }
    }

    /**
     * Reminds the agent of a log line on the task in hand, once per count.
     *
     * @return Generator<mixed, ContextLine>
     */
    private function remindToLog(): Generator
    {
        if ($this->edits !== $this->editsBeforeLog()) {
            return;
        }

        foreach ($this->taskInHand() as $task) {
            $prompt = $task->status->is(TaskStatus::Started) ? 'tasks.prompts.log_now' : 'tasks.prompts.start_and_log';

            yield new ContextLine(__($prompt, [
                'count' => $this->edits,
                'task' => $task->nameForAgents(),
            ]));

            return;
        }

        $this->edits = 0;
    }

    /**
     * The task the agent logs on: the one it started, or for a subagent the first it was given that is not
     * of another project.
     *
     * @return Option<Task>
     */
    private function taskInHand(): Option
    {
        $started = Task::query()->heldBy($this->actorId)->startedLowestNumberFirst()->option();

        if ($started->isDefined() || $this->agents->findFirst(AgentFilters::parentOf($this->actorId))->isEmpty()) {
            return $started;
        }

        return Task::query()
            ->heldBy($this->actorId)
            ->notOfOtherProjects($this->projects->projectOf($this->actorId))
            ->withStatuses(TaskStatus::Open)
            ->nextFirst()
            ->option();
    }

    /**
     * How many edits an agent makes before it is reminded of a log line.
     *
     * @return int
     */
    private function editsBeforeLog(): int
    {
        return $this->settings->numberOf(TasksRootState::EDITS_BEFORE_LOG);
    }
}
