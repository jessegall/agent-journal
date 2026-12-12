<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushRootStates;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Puts the roots of the actor's type at the bottom of its stack, when the actor is made.
 */
final readonly class PushRootStatesCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
    ) {}
}
