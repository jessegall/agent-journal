<?php

declare(strict_types=1);

namespace App\Engine\Bus\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Holds the actor an authenticated command runs as. No caller gives it: the bus fills it with the actor that is signed
 * in, and reading it before the bus did is an error.
 *
 * @phpstan-require-implements AuthenticatedCommand
 */
trait HasAuthenticatedActor
{
    #[AuthenticatedActor]
    public readonly string $authenticatedActorId;

    /**
     * The same command, run as the actor.
     */
    public function withAuthenticatedActor(Actor $actor): static
    {
        return clone ($this, ['authenticatedActorId' => $actor->actorId()]);
    }
}
