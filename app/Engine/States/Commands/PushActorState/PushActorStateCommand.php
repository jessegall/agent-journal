<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\PushActorState;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Puts a state on top of the actor's stack: the direct way in, for tests and setup steps only.
 */
final readonly class PushActorStateCommand extends Command implements AuthenticatedCommand
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $type,
        public array $values,
    ) {}
}
