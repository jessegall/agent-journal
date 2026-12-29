<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

/**
 * A running sign-in is for the actor who started it alone.
 */
#[DecidesForUsers]
final class AccountLoginPolicy
{
    /**
     * Whether the actor may hand the sign-in its code.
     */
    public function update(Actor $actor, AccountLogin $login): bool
    {
        return $login->actor_id === $actor->actorId();
    }

    /**
     * Whether the actor may end the sign-in.
     */
    public function delete(Actor $actor, AccountLogin $login): bool
    {
        return $this->update($actor, $login);
    }
}
