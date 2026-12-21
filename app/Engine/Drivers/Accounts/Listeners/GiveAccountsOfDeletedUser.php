<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Listeners;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Events\UserDeleted;

/**
 * Gives the accounts of a deleted user to the owner who deleted them, so the agents that run on one go on, and takes them
 * off the accounts others shared with them.
 */
final readonly class GiveAccountsOfDeletedUser
{
    /**
     * Hands the accounts over.
     */
    public function handle(UserDeleted $deleted): void
    {
        Account::query()->where('owner_actor_id', $deleted->userId)->update(['owner_actor_id' => $deleted->ownerId]);
        Account::query()->where('actor_id', $deleted->userId)->update(['actor_id' => $deleted->ownerId]);

        foreach (Account::query()->whereJsonContains('user_ids', $deleted->userId)->get() as $account) {
            $account->user_ids = array_values(array_diff($account->user_ids, [$deleted->userId]));

            $account->save();
        }
    }
}
