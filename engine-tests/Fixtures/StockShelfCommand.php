<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Makes a shelf.
 */
final readonly class StockShelfCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        public string $label,
    ) {}
}
