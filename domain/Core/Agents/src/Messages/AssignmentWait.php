<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Options\Option;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Says whether an agent waits for something, such as a child agent at work.
 */
#[Scoped]
final readonly class AssignmentWait implements Contracts\AssignmentWait
{
    public function __construct(
        private AssignmentReader $assignments,
        private KnownFrameReader $frames,
        private UserChats $userChats,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $inboxId, string $actorId): bool
    {
        return $this->assignments->activeWorkOf($inboxId, $actorId)->filter($this->isAwaiting(...))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasWorkingChild(string $actorId): bool
    {
        if (Agent::query()->below($actorId)->busyOrAmong([])->exists()) {
            return true;
        }

        $waitingActorIds = $this->frames->allHoldersOf(WaitingState::class);

        if ($waitingActorIds === []) {
            return false;
        }

        return Agent::query()->below($actorId)->busyOrAmong($waitingActorIds)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepsWordsBack(string $inboxId, string $actorId): bool
    {
        return $this->userChats->userIn($inboxId)->isEmpty() && $this->isWaiting($inboxId, $actorId);
    }

    /**
     * Whether something is still to come for the child agent in the work.
     */
    private function isAwaiting(AgentAssignment $work): bool
    {
        return $this->assignments->isWaitingForCommand($work->asResource())
            || $this->isAskingIn($work)
            || $this->hasWorkingChild($work->child_actor_id);
    }

    /**
     * Whether the newest message of the inbox is one of the agent that asks for an answer.
     */
    private function isAskingIn(AgentAssignment $work): bool
    {
        return Option::fromValue($this->assignments->newestIn($work->inbox_id)->last())
            ->filter(static fn (MessageContract $message): bool => $message->actorId === $work->child_actor_id)
            ->filter(static fn (MessageContract $message): bool => $message->requestsAnswer)
            ->isDefined();
    }
}
