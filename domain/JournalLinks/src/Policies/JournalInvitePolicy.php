<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\JournalLinks\Models\JournalInvite;

/**
 * An invite is cancelled by who made it, by the user of the agent that made it, or by an owner of the journal.
 */
final readonly class JournalInvitePolicy
{
    public function __construct(private JournalOwners $owners, private ActorUserReader $users) {}

    /**
     * Whether the actor may cancel the invite.
     */
    public function delete(Actor $actor, JournalInvite $invite): bool
    {
        return in_array($invite->actor_id, $this->users->idsUnder($actor->actorId()), true)
            || $this->owners->includes($actor);
    }
}
