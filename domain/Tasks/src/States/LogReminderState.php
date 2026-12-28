<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\ActorIds;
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
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskHolderChanged;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskFocusReader;
use Generator;
use Override;

/**
 * Counts the edits an agent makes without a log line: it reminds the agent after enough of them, and holds its edits when
 * it goes on without one. It leaves once the count is back at nothing.
 */
#[State(AgentActorType::class, 'tasks.log', uniqueBy: new Some([]))]
final class LogReminderState extends ActorState implements ToolRuleSource
{
    /**
     * How many edits an agent can still make once it was reminded of a log line.
     */
    private const int EDITS_AFTER_ASKING = 10;

    /**
     * The edits the agent made since the last log line or change of a task of its own.
     */
    public int $edits = 0;

    public function __construct(
        private readonly Settings $settings,
        private readonly WorkingProjectReader $projects,
        private readonly AgentsApi $agents,
        private readonly TaskFocusReader $focus,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->edits === 0;
    }

    /**
     * Holds the edits of one that was reminded of a log line and went on without writing one.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if ($this->edits < $this->editsBeforeLog() + self::EDITS_AFTER_ASKING) {
            return [];
        }

        return [...$this->refusal()->map(ToolRuleData::deny(ToolConditionData::ofTypes(ToolType::Write), ?))];
    }

    // ----------[ Hooks ]----------

    /**
     * Counts an edit, and reminds the agent of a log line after enough of them.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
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

    /**
     * Starts the count of edits again once a task was taken from the agent.
     *
     * @param  TaskHolderChanged  $event
     * @return list<never>
     */
    #[ForActor('previousHolderId')]
    public function onTaskHolderChanged(TaskHolderChanged $event): array
    {
        $this->forgetEditsOf($event->previousHolderId);

        return [];
    }

    /**
     * Starts the count of edits again once a task of the agent was deleted.
     *
     * @param  TaskDeleted  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskDeleted(TaskDeleted $event): array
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
     * Why the edits are held; none while the agent has no task to write a log line on.
     *
     * @return Option<string>
     */
    private function refusal(): Option
    {
        return $this->taskInHand()->map(static fn (Task $task): string => __('tasks.prompts.log_before_edit', [
            'task' => $task->nameForAgents(),
        ]));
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
     * The task the agent logs on: the one in focus, which it started last, or else the first it has from an agent above
     * it that is not of another project.
     *
     * @return Option<Task>
     */
    private function taskInHand(): Option
    {
        $started = $this->focus->startedBy($this->actors->actorOf($this->actorId));

        if ($started->isNotEmpty()) {
            return new Some($started->firstOrFail());
        }

        return Task::query()
            ->heldBy($this->actorId)
            ->comingFrom($this->agents->findMany(AgentFilters::above($this->actorId), new ActorIds()))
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
