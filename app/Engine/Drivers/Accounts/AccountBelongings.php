<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Actors\Contracts\ActorBelongingsSource;
use App\Engine\Drivers\Accounts\Models\Account;
use Override;

/**
 * How many accounts a user manages.
 */
final readonly class AccountBelongings implements ActorBelongingsSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function belongingsOf(array $actorIds): array
    {
        return Account::query()
            ->whereIn('owner_actor_id', $actorIds)
            ->pluck('owner_actor_id')
            ->countBy()
            ->map(trans_choice('core.engine.drivers.accounts.belongings', ?))
            ->all();
    }
}
