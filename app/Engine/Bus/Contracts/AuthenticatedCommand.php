<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * A command whose handler uses the actor running it: the bus fills the trait HasAuthenticatedActor with the signed-in
 * actor, so no caller chooses who acts.
 */
interface AuthenticatedCommand
{
    public string $authenticatedActorId { get; }

    /**
     * The same command, run as the actor.
     */
    public function withAuthenticatedActor(Actor $actor): static;
}
