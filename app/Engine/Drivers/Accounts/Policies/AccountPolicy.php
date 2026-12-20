<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;

/**
 * An account is used by everyone, and changed by its owner alone.
 */
final class AccountPolicy
{
    /**
     * Whether the actor may rename the account.
     */
    public function update(Actor $actor, Account $account): bool
    {
        return $account->isOwnedBy($actor);
    }

    /**
     * Whether the actor may remove the account.
     */
    public function delete(Actor $actor, Account $account): bool
    {
        return $this->update($actor, $account);
    }
}
