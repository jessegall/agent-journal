<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

/**
 * The records of the signed-in actor, a user or an agent.
 */
readonly class AuthenticatedActor extends ActorScope
{
    public function __construct()
    {
        parent::__construct(new EntryValue('authentication.actor'));
    }
}
