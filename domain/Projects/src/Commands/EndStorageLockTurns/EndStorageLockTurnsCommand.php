<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndStorageLockTurns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Resources\StorageLockResource;

/**
 * Lets others have a turn in every folder the actor wrote in, once its turn ended while a command of it still writes.
 *
 * @extends ProjectCommand<list<StorageLockResource>>
 */
final readonly class EndStorageLockTurnsCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
