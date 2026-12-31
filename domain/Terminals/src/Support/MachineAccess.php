<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Contracts\PrivateTurns;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Terminals\Exceptions\MachineStartRefused;

/**
 * A machine is available only to its user and their agents in chats with no outside members.
 */
final readonly class MachineAccess
{
    public function __construct(
        private ActorUserReader $users,
        private UserActorType $userType,
        private InboxesApi $inboxes,
        private PrivateTurns $turns,
    ) {}

    /**
     * The user for whom an actor may start work from this run.
     */
    public function ownerFor(Actor $actor, RunOrigin $origin): string
    {
        $ownerId = $this->users->userIdOf($actor->actorId());

        if ($origin->actorId !== $actor->actorId() || ! $this->userType->includesAnyOf([$ownerId])) {
            throw MachineStartRefused::unknown();
        }

        if (! $this->turns->isPrivateTo($ownerId, $actor->actorId(), $origin->runId)) {
            throw MachineStartRefused::sharedChat();
        }

        return $ownerId;
    }

    /**
     * Refuses when this chat includes anyone outside the machine owner's agents.
     */
    public function requirePrivateInbox(Actor $actor, string $ownerId, string $inboxId): void
    {
        $filters = InboxFilters::forActor($actor)->only($inboxId)->withMembers();

        $private = $this->inboxes->findFirst($filters)->filter(
            fn (InboxContract $inbox): bool => $this->users->allUnder($ownerId, $inbox->memberActorIds()),
        );

        if ($private->isEmpty()) {
            throw MachineStartRefused::sharedChat();
        }
    }
}
