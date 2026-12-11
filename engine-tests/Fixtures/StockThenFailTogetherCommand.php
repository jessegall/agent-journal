<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Stocks a shelf, then fails, in one transaction.
 */
final readonly class StockThenFailTogetherCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
    ) {}
}
