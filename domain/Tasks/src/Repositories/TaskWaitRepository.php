<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Contracts\TaskWaitRepository as TaskWaitResolverContract;
use Domain\Tasks\Dtos\TaskWaitLink;
use Domain\Tasks\Dtos\TaskWaitRelationship;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Resolvers\TaskWaitResolver;
use Illuminate\Support\Collection;

/**
 * Reads the waits between tasks with a fixed number of queries: the waits, then the other tasks of the page in one
 * batch; each wait is judged by TaskWait's one rule.
 */
final readonly class TaskWaitRepository implements TaskWaitResolverContract
{
    public const int MOST_WAITS_SHOWN = 100;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskWaitResolver $wait,

        #[Resolver]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private TaskVisibility $visibility,

    ) {}

    public function waitsOf(string $taskId): TaskWaitRelationship
    {
        $this->visibility->requireVisible($taskId);
        $waits = $this->wait->forDependent($taskId, self::MOST_WAITS_SHOWN)->many()->resolve();
        $holds = $this->wait->onPrerequisite($taskId, self::MOST_WAITS_SHOWN)->many()->resolve();

        $others = $this->relatedTasks($waits, $holds);

        $self = $this->task->forId($taskId)->one()->resolve();

        $waitsFor = self::prerequisiteLinks($waits, $others);
        $holdsUp = self::dependentLinks($holds, $others, $self);

        return new TaskWaitRelationship(
            $waitsFor,
            $holdsUp,
        );
    }

    public function withWaitsAmong(array $ids): array
    {
        $this->actors->actor();

        return $this->wait->dependentIdsAmong($ids)->resolve();
    }

    public function readyAmong(array $ids): array
    {
        $this->actors->actor();
        $waits = $this->wait->forDependents($ids)->many()->resolve();

        $idsOfPrerequisites = self::prerequisiteIds($waits);
        $prerequisites = $this->task->forIds($idsOfPrerequisites)->resolve();

        $blocked = [];

        foreach ($waits as $wait) {
            if (! $wait->isSatisfiedBy(($prerequisites[$wait->prerequisite_task_id] ?? null)?->status)) {
                $blocked[$wait->dependent_task_id] = true;
            }
        }

        $ready = collect($ids)->reject(fn (string $id) => isset($blocked[$id]))->all();

        return array_values($ready);
    }

    /**
     * The link to the other task of the wait; the wait is judged by its prerequisite, whichever side is shown.
     */
    private static function linkOf(
        TaskWait $wait,
        Task|null $other,
        string $otherId,
        Task|null $prerequisite,
    ): TaskWaitLink {
        $number = $other?->number;
        $title = $other?->title;
        $status = $other?->status;
        $isSatisfied = $wait->isSatisfiedBy($prerequisite?->status);

        $skippedAt = self::skippedAt($wait);

        $skippedBy = self::skippedBy($wait);

        return new TaskWaitLink(
            $otherId,
            $number,
            $title,
            $status,
            $isSatisfied,
            $wait->skip_reason,
            $skippedAt,
            $skippedBy,
        );
    }

    private static function skippedAt(TaskWait $wait): CarbonImmutable|null
    {
        if ($wait->skipped_at === null) {
            return null;
        }

        return CarbonImmutable::parse($wait->skipped_at);
    }

    private static function skippedBy(TaskWait $wait): ActorReference|null
    {
        if ($wait->skipped_by_type === null || $wait->skipped_by_id === null) {
            return null;
        }

        return ActorReference::fromStored($wait->skipped_by_type, $wait->skipped_by_id);
    }

    /**
     * @param  Collection<int, TaskWait>  $waits
     * @param  Collection<int, TaskWait>  $holds
     * @return array<string, Task>
     */
    private function relatedTasks(Collection $waits, Collection $holds): array
    {
        $prerequisites = self::prerequisiteIds($waits);
        $dependents = array_map(strval(...), $holds->pluck('dependent_task_id')->all());
        $ids = array_values([...$prerequisites, ...$dependents]);

        return $this->task->forIds($ids)->resolve();
    }

    /**
     * @param  Collection<int, TaskWait>  $waits
     * @return list<string>
     */
    private static function prerequisiteIds(Collection $waits): array
    {
        $ids = array_map(strval(...), $waits->pluck('prerequisite_task_id')->all());

        return array_values($ids);
    }

    /**
     * @param  Collection<int, TaskWait>  $waits
     * @param  array<string, Task>  $others
     * @return list<TaskWaitLink>
     */
    private static function prerequisiteLinks(Collection $waits, array $others): array
    {
        $prerequisiteLinks = $waits->map(fn (TaskWait $wait) => self::linkOf(
            $wait,
            $others[$wait->prerequisite_task_id] ?? null,
            $wait->prerequisite_task_id,
            $others[$wait->prerequisite_task_id] ?? null,
        ));

        return array_values($prerequisiteLinks->all());
    }

    /**
     * @param  Collection<int, TaskWait>  $holds
     * @param  array<string, Task>  $others
     * @return list<TaskWaitLink>
     */
    private static function dependentLinks(Collection $holds, array $others, Task $self): array
    {
        $dependentLinks = $holds->map(fn (TaskWait $wait) => self::linkOf(
            $wait,
            $others[$wait->dependent_task_id] ?? null,
            $wait->dependent_task_id,
            $self,
        ));

        return array_values($dependentLinks->all());
    }
}
