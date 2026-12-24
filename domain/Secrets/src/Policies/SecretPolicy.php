<?php

declare(strict_types=1);

namespace Domain\Secrets\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Secrets\Models\Secret;

/**
 * Who may delete a secret: the person who gave it.
 */
final class SecretPolicy
{
    /**
     * Whether the actor may delete the secret.
     */
    public function delete(Actor $actor, Secret $secret): bool
    {
        return $secret->actor_id === $actor->actorId();
    }
}
