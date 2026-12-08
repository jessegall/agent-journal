<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use Carbon\CarbonImmutable;
use Domain\Tasks\Contracts\TaskDependencyRepository as TaskDependencyResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskDependencyLink;
use Domain\Tasks\Dtos\TaskDependencyRelationship;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Reads the waits between tasks with a fixed number of queries: the waits, then the other tasks of the page in one
 * batch; each wait is judged by TaskDependency's one rule.
 */
final readonly class TaskDependencyRepository implements TaskDependencyResolverContract
{
    public const int MOST_WAITS_SHOWN = 100;

    public function __construct(
        private CurrentActor $actors,
        private TaskVisibility $visibility,
    ) {}

    public function waitsOf(string $taskId): TaskDependencyRelationship
    {
        $this->visibility->requireVisible($taskId);
        $self = TaskResolver::one($taskId)->resolve();
        $waits = $self->waits()->oldestFirst()->limit(self::MOST_WAITS_SHOWN)->get();
        $holds = $self->dependentWaits()->oldestFirst()->limit(self::MOST_WAITS_SHOWN)->get();

        $others = $this->relatedTasks($waits, $holds);

        $waitsFor = self::prerequisiteLinks($waits, $others);
        $holdsUp = self::dependentLinks($holds, $others, $self);

        return new TaskDependencyRelationship(
            $waitsFor,
            $holdsUp,
        );
    }

    public function withWaitsAmong(array $ids): array
    {
        $this->actors->actor();

        $waits = self::waitsOfTasks($ids);
        $dependentIds = $waits->pluck('dependent_task_id')->unique();

        return array_values($dependentIds->all());
    }

    public function readyAmong(array $ids): array
    {
        $this->actors->actor();
        $blocked = self::blockedIds($ids);

        $ready = collect($ids)->reject(fn (string $id) => isset($blocked[$id]))->all();

        return array_values($ready);
    }

    /**
     * The waits of these tasks.
     *
     * @param  list<string>  $ids
     * @return Collection<int, TaskDependency>
     */
    private static function waitsOfTasks(array $ids): Collection
    {
        $resolved = TaskResolver::collection(...$ids)->resolve();
        $tasks = EloquentCollection::make($resolved->all());
        $tasks->load('waits');

        return $tasks->flatMap(static fn (Task $task) => $task->waits)->toBase();
    }

    /**
     * The tasks among these that still wait on a prerequisite, as keys.
     *
     * @param  list<string>  $ids
     * @return array<string, true>
     */
    private static function blockedIds(array $ids): array
    {
        $waits = self::waitsOfTasks($ids);

        $idsOfPrerequisites = self::prerequisiteIds($waits);
        $found = TaskResolver::collection(...$idsOfPrerequisites)->resolve();
        $prerequisites = $found->keyBy('id')->all();

        $blocked = [];

        foreach ($waits as $wait) {
            if (! $wait->isSatisfiedBy(($prerequisites[$wait->prerequisite_task_id] ?? null)?->status)) {
                $blocked[$wait->dependent_task_id] = true;
            }
        }

        return $blocked;
    }

    /**
     * The link to the other task of the wait; the wait is judged by its prerequisite, whichever side is shown.
     */
    private static function linkOf(
        TaskDependency $wait,
        Task|null $other,
        string $otherId,
        Task|null $prerequisite = null,
    ): TaskDependencyLink {
        $number = $other?->number;
        $title = $other?->title;
        $status = $other?->status;
        $isSatisfied = $wait->isSatisfiedBy($prerequisite?->status);

        $skippedAt = self::skippedAt($wait);

        $skippedBy = self::skippedBy($wait);

        return new TaskDependencyLink(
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

    private static function skippedAt(TaskDependency $wait): CarbonImmutable|null
    {
        if ($wait->skipped_at === null) {
            return null;
        }

        return CarbonImmutable::parse($wait->skipped_at);
    }

    private static function skippedBy(TaskDependency $wait): ActorReference|null
    {
        if (self::hasNoSkippingActor($wait)) {
            return null;
        }

        return ActorReference::fromStored($wait->skipped_by_type, $wait->skipped_by_id);
    }

    /**
     * @param  Collection<int, TaskDependency>  $waits
     * @param  Collection<int, TaskDependency>  $holds
     * @return array<string, Task>
     */
    private function relatedTasks(Collection $waits, Collection $holds): array
    {
        $prerequisites = self::prerequisiteIds($waits);
        $dependents = array_map(strval(...), $holds->pluck('dependent_task_id')->all());
        $ids = array_values([...$prerequisites, ...$dependents]);

        $found = TaskResolver::collection(...$ids)->resolve();

        return $found->keyBy('id')->all();
    }

    /**
     * @param  Collection<int, TaskDependency>  $waits
     * @return list<string>
     */
    private static function prerequisiteIds(Collection $waits): array
    {
        $ids = array_map(strval(...), $waits->pluck('prerequisite_task_id')->all());

        return array_values($ids);
    }

    /**
     * @param  Collection<int, TaskDependency>  $waits
     * @param  array<string, Task>  $others
     * @return list<TaskDependencyLink>
     */
    private static function prerequisiteLinks(Collection $waits, array $others): array
    {
        $prerequisiteLinks = $waits->map(fn (TaskDependency $wait) => self::linkOf(
            $wait,
            $others[$wait->prerequisite_task_id] ?? null,
            $wait->prerequisite_task_id,
            $others[$wait->prerequisite_task_id] ?? null,
        ));

        return array_values($prerequisiteLinks->all());
    }

    /**
     * @param  Collection<int, TaskDependency>  $holds
     * @param  array<string, Task>  $others
     * @return list<TaskDependencyLink>
     */
    private static function dependentLinks(Collection $holds, array $others, Task $self): array
    {
        $dependentLinks = $holds->map(fn (TaskDependency $wait) => self::linkOf(
            $wait,
            $others[$wait->dependent_task_id] ?? null,
            $wait->dependent_task_id,
            $self,
        ));

        return array_values($dependentLinks->all());
    }

    private static function hasNoSkippingActor(TaskDependency $wait): bool
    {
        return $wait->skipped_by_type === null || $wait->skipped_by_id === null;
    }
}
