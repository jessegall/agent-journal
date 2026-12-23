<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\JournalLinks\Models\JournalInvite;

/**
 * An invite is withdrawn by who made it, or by an owner of the journal.
 */
final class JournalInvitePolicy
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Whether the actor may withdraw the invite.
     */
    public function delete(Actor $actor, JournalInvite $invite): bool
    {
        return $invite->actor_id === $actor->actorId() || $this->owners->includes($actor);
    }
}
