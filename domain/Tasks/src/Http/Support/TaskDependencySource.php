<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Support\IdList;
use Domain\Tasks\Commands\Support\ResolvesTaskWaits;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskDependencyLink;
use Domain\Tasks\Dtos\TaskDependencyRelationship;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Support\Collection;

/**
 * Reads the waits between tasks with a fixed number of queries: the waits, then the other tasks of the page in one
 * batch; each wait is judged by TaskDependency's one rule.
 *
 * @deprecated
 */
final readonly class TaskDependencySource
{
    use ResolvesTaskWaits;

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

    public function withWaitsAmong(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $this->actors->actor();

        $waits = $this->waitsOfTasks($flatIds);
        $dependentIds = $waits->pluck('dependent_task_id')->unique();

        return array_values($dependentIds->all());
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

        $found = TaskResolver::collection($ids)->resolve();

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
        $prerequisiteLinks = $waits->map(fn (TaskDependency $wait) => $wait->linkTo(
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
        $dependentLinks = $holds->map(fn (TaskDependency $wait) => $wait->linkTo(
            $others[$wait->dependent_task_id] ?? null,
            $wait->dependent_task_id,
            $self,
        ));

        return array_values($dependentLinks->all());
    }
}
