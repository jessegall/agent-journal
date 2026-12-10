<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\Support;

use App\Support\IdList;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Support\Collection;

/**
 * Reads the tasks a plan command names, all in one read, refusing the first id no task has.
 *
 * @deprecated
 */
trait ResolvesTasks
{
    /**
     * @param  string|list<string>  ...$ids
     * @return Collection<string, Task>
     *
     * @throws TaskMissing
     */
    private function tasksOf(array|string ...$ids): Collection
    {
        $flatIds = IdList::flatten($ids);
        $requested = array_values(array_unique($flatIds));
        $tasks = TaskResolver::collection($requested)->resolve()->keyBy('id');
        $missing = collect($requested)->diff($tasks->keys())->values()->all();

        if ($this->hasMissingTasks($missing)) {
            throw TaskMissing::forId($missing[0]);
        }

        return $tasks;
    }

    /**
     * @phpstan-assert-if-true !array{} $missing
     *
     * @param  array<int, mixed>  $missing
     */
    private function hasMissingTasks(array $missing): bool
    {
        return $missing !== [];
    }
}
