<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Contracts\TaskAssignmentRepository as TaskAssignmentResolverContract;
use Domain\Tasks\Dtos\TaskAssignmentCompletion;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads tasks for another domain's assignments. Every agent and the user read every task, but a read needs someone
 * acting in this request.
 */
#[Scoped]
final readonly class TaskAssignmentRepository implements TaskAssignmentResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    /**
     * @param  list<string>  $ids
     * @return list<RecordIdentity>
     */
    public function records(array $ids): array
    {
        $states = $this->statesOf($ids);

        $taskIds = array_keys($states);

        return array_map(fn (string $taskId) => new RecordIdentity(Task::linkType(), $taskId), $taskIds);
    }

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, list<string>>  $groups
     * @return array<TKey, TaskAssignmentCompletion>
     */
    public function completionOf(array $groups): array
    {
        $idGroups = array_values($groups);
        $ids = array_merge(...$idGroups);
        $states = $this->statesOf($ids);

        return array_map(fn (array $taskIds) => self::completionOfTasks($taskIds, $states), $groups);
    }

    /**
     * @param  list<string>  $ids
     * @param  array<string, TaskStatus>  $states
     */
    private static function completionOfTasks(array $ids, array $states): TaskAssignmentCompletion
    {
        $open = collect($ids)->reject(fn (string $taskId) => $states[$taskId]->hasEnded())->all();

        return new TaskAssignmentCompletion(count($ids), count($open));
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, TaskStatus>
     *
     * @throws TaskMissing
     */
    private function statesOf(array $ids): array
    {
        $this->actors->actor();
        $requestedTaskIds = array_values(array_unique($ids));

        $states = $this->task->statusesById($requestedTaskIds)->resolve();

        foreach ($requestedTaskIds as $taskId) {
            if (! $this->hasTaskState($taskId, $states)) {
                throw TaskMissing::forId($taskId);
            }
        }

        return $states;
    }

    /** @param  array<array-key, mixed>  $states */
    private function hasTaskState(string $taskId, array $states): bool
    {
        return array_key_exists($taskId, $states);
    }
}
