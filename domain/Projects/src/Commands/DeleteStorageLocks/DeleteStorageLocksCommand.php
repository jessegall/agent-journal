<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteStorageLocks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Resources\StorageLockResource;

/**
 * Gives back every folder the actor wrote in, once its turn and each command that may write have ended.
 *
 * @extends ProjectCommand<list<StorageLockResource>>
 */
final readonly class DeleteStorageLocksCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
