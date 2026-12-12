<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Stocks two boxes in one transaction and gives back the second.
 */
final readonly class StockBoxesTogetherCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
    ) {}
}
