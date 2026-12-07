<?php

declare(strict_types=1);

namespace Domain\Tasks\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use Domain\Tasks\Models\Task;
use Illuminate\Auth\Access\Response;

/**
 * Task grants govern authoring and working a run; holding the grant is enough, except that a change to a run needs
 * the task's holder.
 */
final readonly class TaskPolicy implements Policy
{
    public const array AUTHOR_ACCESSES = [
        AccessType::Read,
        AccessType::Create,
        AccessType::Edit,
        AccessType::Admin,
    ];

    public static function model(): string
    {
        return Task::class;
    }

    /**
     * Only the actor the task is assigned to changes its run.
     */
    public function changeTaskRun(Actor $caller, Task $task): Response
    {
        if (! $this->holds($task, ActorReference::of($caller))) {
            return Response::deny('The actor does not hold this task.');
        }

        return Response::allow();
    }

    private function holds(Task $task, ActorReference $actor): bool
    {
        return $task->holder()->filter(fn (ActorReference $holder) => $holder->isSameAs($actor))->isDefined();
    }
}
