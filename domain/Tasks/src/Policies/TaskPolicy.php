<?php

declare(strict_types=1);

namespace Domain\Tasks\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Enums\ActorAbility;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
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
     * Starting or resuming a run is refused to a retired agent and to a caller outside the inbox the task is assigned
     * to.
     */
    public function startTaskRun(Actor $caller, Task $task): Response
    {
        $actor = ActorReference::of($caller);

        if (self::isRetiredAgent($actor)) {
            return Response::deny('A retired agent starts no task.');
        }

        if (self::isOutsideHoldingInbox($task, $actor)) {
            return Response::deny('The task is assigned to an inbox the caller is not in.');
        }

        return Response::allow();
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

    private static function isRetiredAgent(ActorReference $actor): bool
    {
        $isAgent = ActorAbility::WorksInSessions->isHeldBy($actor);

        return $isAgent && AgentResolver::one($actor->id)->resolve()->isRetired();
    }

    /**
     * Whether an inbox holds the task and the actor is not among its members.
     */
    private static function isOutsideHoldingInbox(Task $task, ActorReference $actor): bool
    {
        $inbox = $task->holdingInboxId()->map(self::inboxOf(...));

        return $inbox->filterNot(static fn (Inbox $holder) => $holder->hasActiveMember($actor))->isDefined();
    }

    private static function inboxOf(string $inboxId): Inbox
    {
        return InboxResolver::one($inboxId)->resolve();
    }

    private function holds(Task $task, ActorReference $actor): bool
    {
        return $task->holder()->filter(fn (ActorReference $holder) => $holder->isSameAs($actor))->isDefined();
    }
}
