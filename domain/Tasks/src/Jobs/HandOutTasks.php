<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Has the agents a task may wait for offered their next goal: the holder of the one task it is for, or else the agents
 * of its project.
 */
final readonly class HandOutTasks implements Job, ShouldQueue
{
    /**
     * @param  Option<string>  $projectId  none for a task outside every project, which any agent may do
     * @param  Option<string>  $holderId  who has the task it is for; none asks every agent of the project
     */
    public function __construct(public Option $projectId = new None(), public Option $holderId = new None()) {}

    /**
     * The hand-out of one task, for who has it now or else for its project.
     */
    public static function of(Task $task): self
    {
        return new self($task->project_id->map(self::asText(...)), $task->holder_actor_id->map(self::asText(...)));
    }

    /**
     * What tells one hand-out from another: its project and who has the task.
     */
    public function key(): string
    {
        return "{$this->projectId->getOrElse('')} {$this->holderId->getOrElse('')}";
    }

    /**
     * Offers the agents a task may wait for, and that work where it belongs, their next goal.
     */
    public function handle(
        Settings $settings,
        AgentsApi $agents,
        PresenceReader $presence,
        WorkingProjectReader $projects,
    ): void {
        if ($settings->isOn(TasksRootState::AGENTS_CHOOSE)) {
            return;
        }

        $actorIds = $this->holderId->map(static fn (string $holderId): array => [$holderId])
            ->getOrCall(static fn (): array => self::actorIdsWithWork($presence->onlineActorIds()));

        $agents->handOutGoals($this->thereAmong($actorIds, $projects));
    }

    /**
     * Those of the actors a task may wait for: all of them while an open task has no holder, else who has an open one.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private static function actorIdsWithWork(array $actorIds): array
    {
        if (Task::query()->free()->exists()) {
            return $actorIds;
        }

        $holderIds = [];

        foreach (array_chunk($actorIds, QueryLimit::RECORD_LIMIT) as $part) {
            $found = Task::query()
                ->heldByAnyOf($part)
                ->withStatuses(TaskStatus::Open)
                ->holderIds()
                ->toBase()
                ->pluck('holder_actor_id')
                ->all();

            array_push($holderIds, ...array_map(strval(...), array_values($found)));
        }

        return $holderIds;
    }

    /**
     * Those of the actors that work in the project of the hand-out; all of them for one outside every project.
     *
     * @param  list<string>  $actorIds
     * @param  WorkingProjectReader  $projects
     * @return list<string>
     */
    private function thereAmong(array $actorIds, WorkingProjectReader $projects): array
    {
        if ($this->projectId->isEmpty() || $actorIds === []) {
            return $actorIds;
        }

        $working = $projects->projectsOf($actorIds);

        return array_values(array_filter(
            $actorIds,
            fn (string $actorId): bool => $this->projectId->isSameAs(Option::fromArraysValue($working, $actorId)),
        ));
    }

    /**
     * The id as text.
     */
    private static function asText(string $id): string
    {
        return $id;
    }
}
