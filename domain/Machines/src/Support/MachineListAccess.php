<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Machines\Exceptions\MachineRefused;

/**
 * The machines are listed only in a chat with nobody but their user and that user's agents.
 */
final readonly class MachineListAccess
{
    public function __construct(private ActorUserReader $users, private InboxesApi $inboxes, private CurrentRun $run) {}

    /**
     * Refuses an agent whose run works in a chat with anyone else.
     */
    public function require(Actor $actor, string $ownerId): void
    {
        foreach ($this->run->origin() as $origin) {
            $this->requirePrivate($actor, $ownerId, $origin);
        }
    }

    /**
     * Refuses a run whose chat includes anyone outside the owner's agents.
     */
    private function requirePrivate(Actor $actor, string $ownerId, RunOrigin $origin): void
    {
        $inboxId = InboxSubject::inboxIdOf($origin->subject)->getOrThrow(MachineRefused::sharedChat());
        $filters = InboxFilters::forActor($actor)->only($inboxId)->withMembers();

        $private = $this->inboxes->findFirst($filters)->filter(
            fn (InboxContract $inbox): bool => $this->users->allUnder($ownerId, $inbox->memberActorIds()),
        );

        if ($private->isEmpty()) {
            throw MachineRefused::sharedChat();
        }
    }
}
