<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Taken only by an actor of the kind the attribute names.
 */
final readonly class ShelfKeeperOnlyCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor(ShelfKeeper::class)]
        public string $actorKey,
    ) {}
}
