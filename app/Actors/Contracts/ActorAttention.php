<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Actors\AttentionOrigin;
use App\Actors\AttentionOutcome;
use App\Support\ActorReference;

/**
 * Asks an actor to look, inside the caller's transaction: its current runtime is asked for a turn, if it runs in one. Nothing is
 * read or claimed for it.
 */
interface ActorAttention
{
    /**
     * Asks the actor to look at something from the origin: asks a stopped agent for a turn or notifies a user, and says what came of
     * it.
     */
    public function request(ActorReference $actor, AttentionOrigin $origin): AttentionOutcome;
}
