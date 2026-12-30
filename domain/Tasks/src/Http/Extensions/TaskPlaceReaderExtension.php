<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ReaderAdditionData;
use App\Http\Enums\ReaderPart;
use App\Http\Pages\Contracts\PlacedReaderExtension;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AwayActorIds;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Shows on a task who has it and which project it is for, each a link to its page.
 */
final readonly class TaskPlaceReaderExtension implements PlacedReaderExtension
{
    public function __construct(private AgentsApi $agents, private AwayActorIds $away) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function part(): ReaderPart
    {
        return ReaderPart::Additions;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ReaderAdditionData $added, RecordReference $record): ReaderAdditionData
    {
        if (! $record->isOf(Task::class)) {
            return $added;
        }

        foreach (Task::query()->with('holder')->whereKey($record->id)->option() as $task) {
            return self::withProjectOf($this->withHolderOf($added, $task), $task);
        }

        return $added;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadEvents(RecordReference $record): array
    {
        if (! $record->isOf(Task::class)) {
            return [];
        }

        $events = [];

        foreach (Task::findById($record->id) as $task) {
            // A user who has the task has no events of an agent.
            $holders = $task->holder_actor_id->flatMap($this->agentOf(...))
                ->map(static fn (AgentContract $agent): RecordReference => RecordReference::toActor($agent->actorId));

            $projects = [...$task->project_id->map(RecordReference::to(Project::class, ?))];

            $events = [
                ...DataResolver::broadcastNamesAt([AgentEvent::class], [...$holders]),
                ...DataResolver::broadcastNamesAt([ProjectEvent::class], $projects),
            ];
        }

        return $events;
    }

    /**
     * The part with who has the task: an agent as a link to its page, and that it waits when its terminal is closed.
     */
    private function withHolderOf(ReaderAdditionData $added, Task $task): ReaderAdditionData
    {
        $label = __('tasks.creation_forms.label.holder');

        foreach ($task->holder_actor_id as $holderId) {
            foreach ($this->agentOf($holderId) as $agent) {
                $linked = $added->withLinkedField($label, $agent->name, route('agents.show', $agent->id));

                if ($this->isWaitingFor($holderId, $task)) {
                    return $linked->withSubtitle(__('tasks.holder.waits_for_terminal'));
                }

                return $linked;
            }
        }

        return $added->withField($label, $task->holderName());
    }

    /**
     * The agent that has the task, looked up once for a page; none for a user.
     *
     * @param  string  $holderId
     * @return Option<AgentContract>
     */
    private function agentOf(string $holderId): Option
    {
        return once(fn (): Option => $this->agents->findFirst(AgentFilters::forActors($holderId)));
    }

    /**
     * Whether the task waits to begin until the terminal of its holder opens.
     */
    private function isWaitingFor(string $holderId, Task $task): bool
    {
        return $task->waitsToBegin()
            && $this->agents->findMany(AgentFilters::forActors($holderId), $this->away) !== [];
    }

    /**
     * The part with the project the task is for, that it has none, or that nobody chose one yet.
     */
    private static function withProjectOf(ReaderAdditionData $added, Task $task): ReaderAdditionData
    {
        $label = __('tasks.creation_forms.label.project');

        return $task->findProjectName()
            ->map(static fn (ProjectName $project): ReaderAdditionData => $added->withLinkedField(
                $label,
                $project->name,
                route('projects.show', $project->id),
            ))
            ->getOrCall(static fn (): ReaderAdditionData => $added->withField($label, $task->projectName()));
    }
}
