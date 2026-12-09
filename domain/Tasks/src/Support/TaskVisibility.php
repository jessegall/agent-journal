<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\Contracts\CurrentActor;
use App\Projects\Contracts\ProjectOwned;
use App\Support\IdList;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Contracts\TaskVisibility as TaskVisibilityContract;
use Domain\Tasks\Dtos\TaskSummary;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Checks tasks for the actor of this request, all ids in one read. Every agent and the user read every task.
 */
#[Scoped]
final readonly class TaskVisibility implements TaskVisibilityContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    public function requireVisible(string $taskId): void
    {
        $this->requireAllVisible($taskId);
    }

    /**
     * @param  string|list<string>  ...$ids
     */
    public function requireAllVisible(array|string ...$ids): void
    {
        $this->foundTasks(...$ids);
    }

    public function requireAllVisibleBeside(ProjectOwned $joined, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        foreach ($this->foundTasks($flatIds) as $task) {
            $task->assertSameProjectAs($joined);
        }
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return list<TaskSummary>
     */
    public function summaries(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $tasks = $this->foundTasks($flatIds);

        return array_map(fn (string $taskId) => $tasks[$taskId]->summary, $flatIds);
    }

    /**
     * Every task of the ids, keyed by id, read once for the actor of this request; refused when one is missing.
     *
     * @param  string|list<string>  ...$ids
     * @return Collection<string, Task>
     */
    private function foundTasks(array|string ...$ids): Collection
    {
        $flatIds = IdList::flatten($ids);

        $this->actors->actor();
        $requestedTaskIds = array_values(array_unique($flatIds));
        $found = $this->task->collection(...$requestedTaskIds)->resolve();
        $tasks = $found->keyBy('id');
        $foundIds = [...$tasks->keys()->map(strval(...))];
        $this->assertAllFound($requestedTaskIds, $foundIds);

        return $tasks;
    }

    /**
     * @param  list<string>  $requestedTaskIds
     * @param  list<string>  $visibleTaskIds
     */
    private function assertAllFound(array $requestedTaskIds, array $visibleTaskIds): void
    {
        $unavailableTaskIds = array_values(array_diff($requestedTaskIds, $visibleTaskIds));

        if ($this->hasUnavailableTaskIds($unavailableTaskIds)) {
            throw TaskMissing::forId($unavailableTaskIds[0]);
        }
    }

    /**
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasUnavailableTaskIds(mixed $ids): bool
    {
        return $ids !== [];
    }
}
