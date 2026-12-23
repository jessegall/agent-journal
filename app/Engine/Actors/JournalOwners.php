<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Models\User;

/**
 * The actors that own the journal: they read along everywhere and manage what belongs to the whole journal.
 */
final readonly class JournalOwners
{
    /**
     * Whether the actor is an owner of the journal.
     */
    public function includes(Actor $actor): bool
    {
        return User::ownsJournal($actor->actorId());
    }
}
