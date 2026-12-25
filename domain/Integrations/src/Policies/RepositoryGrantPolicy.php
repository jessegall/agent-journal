<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Models\RepositoryGrant;

/**
 * What a user gave with their account is taken back by that user alone.
 */
final class RepositoryGrantPolicy
{
    /**
     * Whether the actor may take it back.
     */
    public function delete(Actor $actor, RepositoryGrant $grant): bool
    {
        return $grant->account->isOwnedBy($actor);
    }
}
