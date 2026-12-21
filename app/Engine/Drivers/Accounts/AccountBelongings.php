<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Actors\Contracts\UserBelongingsSource;
use App\Engine\Drivers\Accounts\Models\Account;
use Override;

/**
 * How many accounts a user manages.
 */
final readonly class AccountBelongings implements UserBelongingsSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function belongingsOf(array $userIds): array
    {
        return Account::query()
            ->whereIn('owner_actor_id', $userIds)
            ->pluck('owner_actor_id')
            ->countBy()
            ->map(static fn (int $count): string => trans_choice('core.engine.drivers.accounts.belongings', $count))
            ->all();
    }
}
