<?php

declare(strict_types=1);

namespace App\Sessions\Commands\BeginDriverTurn;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The turn is handed to the ready generation, before its prompt is written; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(BeginDriverTurnHandler::class)]
final readonly class BeginDriverTurnCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public string $generation,
    ) {}
}
