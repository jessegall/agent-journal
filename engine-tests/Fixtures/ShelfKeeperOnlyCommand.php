<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Taken only by an actor of the kind the attribute names.
 */
final readonly class ShelfKeeperOnlyCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor(ShelfKeeper::class)]
        public string $authenticatedActorId,
    ) {}
}
