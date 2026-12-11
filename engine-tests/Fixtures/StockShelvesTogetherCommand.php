<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Stocks two shelves in one transaction and gives back the second.
 */
final readonly class StockShelvesTogetherCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
    ) {}
}
