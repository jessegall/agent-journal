<?php

declare(strict_types=1);

namespace Domain\Tasks\Policies;

use App\Access\Contracts\RecordPolicy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskHolderService;
use Illuminate\Auth\Access\Response;

/**
 * Task grants govern authoring and working a run. Changes to a run require its holder.
 */
final readonly class TaskPolicy implements RecordPolicy
{
    public const array AUTHOR_ACCESSES = [
        AccessType::Read,
        AccessType::Create,
        AccessType::Edit,
        AccessType::Admin,
    ];

    public function __construct(private TaskHolderService $holders) {}

    public static function model(): string
    {
        return Task::class;
    }

    public static function requiresRecord(AccessType $access): bool
    {
        return match ($access) {
            AccessType::StartTaskRun, AccessType::ChangeTaskRun => true,
            default => false,
        };
    }

    public function permits(Actor $actor, Task $task, AccessType $access): Response
    {
        return match ($access) {
            AccessType::StartTaskRun => Response::allow(),
            AccessType::ChangeTaskRun => $this->editResponse($actor, $task),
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
