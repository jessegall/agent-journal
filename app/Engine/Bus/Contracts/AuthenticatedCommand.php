<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\Attributes\AuthenticatedActor;

/**
 * A command whose handler uses the actor running it: it carries that actor's id, which the bus binds to the handler's
 * $actor. A command whose handler does not use the actor carries none.
 */
interface AuthenticatedCommand
{
    #[AuthenticatedActor]
    public string $authenticatedActorId { get; }
}
