<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Dispatches another command from inside its handler, which the bus refuses.
 */
final readonly class NestCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
    ) {}
}
