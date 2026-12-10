<?php

declare(strict_types=1);

namespace Domain\Actors\Commands\CreateActor;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Actors\Commands\ActorCommand;

/**
 * Makes a new actor.
 */
final readonly class CreateActorCommand extends ActorCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
    ) {}
}
