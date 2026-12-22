<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Listeners;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Events\ActorLeft;

/**
 * Gives the accounts of a deleted user to the owner who deleted them, so the agents that run on one go on, and takes them
 * off the accounts others shared with them.
 */
final readonly class GiveAccountsOfDeletedUser
{
    /**
     * Hands the accounts over.
     */
    public function handle(ActorLeft $deleted): void
    {
        Account::query()->where('owner_actor_id', $deleted->actorId)->update(['owner_actor_id' => $deleted->heirId]);
        Account::query()->where('actor_id', $deleted->actorId)->update(['actor_id' => $deleted->heirId]);

        foreach (Account::query()->whereJsonContains('user_ids', $deleted->actorId)->get() as $account) {
            $account->user_ids = array_values(array_diff($account->user_ids, [$deleted->actorId]));

            $account->save();
        }
    }
}
