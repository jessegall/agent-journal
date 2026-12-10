<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Makes a shelf and yields a second shelf's command to follow.
 */
final readonly class StockTwoShelvesCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
    ) {}
}
