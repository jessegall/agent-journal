<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishDriverTurn;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * The provider ended the turn the generation runs, cleanly or not; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(FinishDriverTurnHandler::class)]
final readonly class FinishDriverTurnCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public string $generation,
        public bool $isCompleted,
    ) {}
}
