<?php

declare(strict_types=1);

namespace App\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Models\User;

/**
 * The users of the journal are managed by its owners alone.
 */
#[DecidesForUsers]
final readonly class UserPolicy
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Whether the actor may add a user.
     */
    public function create(Actor $actor): bool
    {
        return $this->owners->includes($actor);
    }

    /**
     * Whether the actor may change the user, and see the link they join with.
     */
    public function update(Actor $actor, User $user): bool
    {
        return $this->owners->includes($actor);
    }
}
