<?php

declare(strict_types=1);

namespace Domain\Tasks\Policies;

use App\Access\Contracts\RecordPolicy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskHolders;
use Illuminate\Auth\Access\Response;

/**
 * Who may work a task's run: anyone granted Create may open or resume one, and the task itself refuses a run another
 * holds; only the run's holder finishes, blocks or cancels it.
 */
final readonly class TaskRunPolicy implements RecordPolicy
{
    public function __construct(private TaskHolders $holders) {}

    public static function model(): string
    {
        return Task::class;
    }

    public function permits(Actor $actor, Task $task, AccessType $access): Response
    {
        return match ($access) {
            AccessType::Create => Response::allow(),
            AccessType::Edit => $this->editResponse($actor, $task),
            default => Response::deny(),
        };
    }

    /**
     * An edit is allowed only to the actor the task is assigned to.
     */
    private function editResponse(Actor $actor, Task $task): Response
    {
        if (! $this->holds($task, ActorReference::of($actor))) {
            return Response::deny('The actor does not hold this task.');
        }

        return Response::allow();
    }

    private function holds(Task $task, ActorReference $actor): bool
    {
        return $this->holders->holderOf($task)->filter(fn (ActorReference $holder) => $holder->isSameAs($actor))->isDefined();
    }
}
