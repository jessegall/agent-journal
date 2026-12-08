<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignable;
use App\Assignments\Contracts\AssignableProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\None;
use PhpOption\Option;

/**
 * Tasks as assignable records: every signed-in actor may see every task, and a task's work is over once it finished or
 * was cancelled.
 */
#[Scoped]
final readonly class TaskAssignmentProvider implements AssignableProvider
{
    /**
     * @param  TaskResolver<Task>  $assignableTasks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskResolver $taskResolver,

        #[Lock(ReadLock::KeyShare)]
        private TaskResolver $assignableTasks,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    public function requireAssignable(RecordIdentity $record): Assignable
    {
        $this->actors->actor();

        $unavailable = RecordUnavailable::for($record);

        $locked = $this->assignableTasks->option($record->id)->locked(ReadLock::KeyShare);

        return $locked->resolve()->getOrThrow($unavailable);
    }

    /**
     * @param  list<RecordIdentity>  $records
     * @return list<RecordIdentity>
     */
    public function visibleRecords(array $records): array
    {
        $this->actors->actor();

        $requestedIds = array_map(fn (RecordIdentity $record) => $record->id, $records);
        $visibleTaskIds = $this->taskResolver->existingIdsAmong($requestedIds)->resolve();

        $visible = array_filter($records, fn (RecordIdentity $record) => in_array($record->id, $visibleTaskIds, true));

        return array_values($visible);
    }

    public function ownersOf(array $records): array
    {
        return Task::projectOwnersAmong(array_map(fn (RecordIdentity $record) => $record->id, $records));
    }

    /**
     * @param  list<Assignable>  $records
     * @return list<RecordIdentity>
     */
    public function finishedRecords(array $records): array
    {
        $finished = array_filter(
            $records,
            fn (Assignable $record) => $record instanceof Task && $record->status->hasEnded(),
        );

        $assignmentIdentities = array_map(fn (Task $task) => $task->assignmentIdentity(), $finished);

        return array_values($assignmentIdentities);
    }

    public function finishedRecovery(RecordIdentity $record): Option
    {
        return None::create();
    }
}
