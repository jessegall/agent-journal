<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * A connection gives its data to the actor it is for, and is changed by its owner alone.
 */
final class IntegrationAccountPolicy
{
    /**
     * Whether the actor may read what the service gives with the account.
     */
    public function view(Actor $actor, IntegrationAccount $account): bool
    {
        return $account->actor_id === $actor->actorId();
    }

    /**
     * Whether the actor may approve the reads of the account or renew its code.
     */
    public function update(Actor $actor, IntegrationAccount $account): bool
    {
        return $account->isOwnedBy($actor);
    }

    /**
     * Whether the actor may disconnect the account.
     */
    public function delete(Actor $actor, IntegrationAccount $account): bool
    {
        return $this->update($actor, $account);
    }
}
