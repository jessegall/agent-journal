<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories\Support;

use App\Actors\Contracts\CurrentActor;
use App\Projects\Contracts\ProjectOwned;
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
        $this->requireAllVisible([$taskId]);
    }

    /**
     * @param  list<string>  $ids
     */
    public function requireAllVisible(array $ids): void
    {
        $this->actors->actor();
        $unique = array_unique($ids);
        $requestedTaskIds = array_values($unique);

        $visibleTaskIds = $this->task->existingIdsAmong($requestedTaskIds)->resolve();

        $this->assertAllFound($requestedTaskIds, $visibleTaskIds);
    }

    public function requireAllVisibleBeside(array $ids, ProjectOwned $joined): void
    {
        foreach ($this->foundTasks($ids) as $task) {
            $task->assertSameProjectAs($joined);
        }
    }

    /**
     * @param  list<string>  $ids
     * @return list<TaskSummary>
     */
    public function summaries(array $ids): array
    {
        $tasks = $this->foundTasks($ids);

        return array_map(fn (string $taskId) => $tasks[$taskId]->summary, $ids);
    }

    /**
     * Every task of the ids, keyed by id, read once for the actor of this request; refused when one is missing.
     *
     * @param  list<string>  $ids
     * @return Collection<string, Task>
     */
    private function foundTasks(array $ids): Collection
    {
        $this->actors->actor();
        $requestedTaskIds = array_values(array_unique($ids));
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

    /** @phpstan-assert-if-true !array{} $unavailableTaskIds */
    private function hasUnavailableTaskIds(mixed $unavailableTaskIds): bool
    {
        return $unavailableTaskIds !== [];
    }
}
