<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishDriverTurn;

use App\Bus\Attributes\HandledBy;
use App\Sessions\Enums\TurnEnd;
use App\Sessions\SessionCommand;

/**
 * The turn the generation runs ended: completed, failed, or with no way to know whether its prompt ran; only the
 * driver owner runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(FinishDriverTurnHandler::class)]
final readonly class FinishDriverTurnCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public TurnEnd $end,
        public string $generation,
    ) {}
}
