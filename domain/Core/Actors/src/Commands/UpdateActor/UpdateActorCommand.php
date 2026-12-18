<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Commands\UpdateActor;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Actors\Commands\ActorCommand;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;

/**
 * Gives an actor the name it goes by.
 *
 * @extends ActorCommand<ActorResource>
 */
final readonly class UpdateActorCommand extends ActorCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $namedActorId,
        public UpdateActorData $data,
    ) {}
}
