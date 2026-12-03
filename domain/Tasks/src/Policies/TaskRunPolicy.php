<?php

declare(strict_types=1);

namespace Domain\Tasks\Policies;

use App\Access\Contracts\RecordPolicy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Processes\Contracts\RunClaims;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Illuminate\Auth\Access\Response;

/**
 * Who may work a task's run: anyone granted Create may open or resume one, and the task itself refuses a run another
 * holds; only the run's holder finishes, blocks or cancels it.
 */
final readonly class TaskRunPolicy implements RecordPolicy
{
    public function __construct(private RunClaims $claims) {}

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
     * An edit is allowed only to the actor that holds the task's latest run.
     */
    private function editResponse(Actor $actor, Task $task): Response
    {
        if (! $this->holdsTheRun($task, ActorReference::of($actor))) {
            return Response::deny('The actor does not hold this run.');
        }

        return Response::allow();
    }

    /**
     * Whether the actor's claim on the task's latest run still stands.
     */
    private function holdsTheRun(Task $task, ActorReference $actor): bool
    {
        $run = $task->currentRun();
        $holder = $this->holder($run);

        return $holder !== null && $holder->isSameAs($actor);
    }

    private function holder(TaskRun|null $run): ActorReference|null
    {
        if ($run === null) {
            return null;
        }

        return $this->claims->holderOf($run->assignmentIdentity())->getOrElse(null);
    }
}
