<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishDriverTurn;

use App\Bus\Attributes\HandledBy;
use App\Sessions\Data\TurnFailure;
use App\Sessions\SessionCommand;

/**
 * The turn the generation runs ended: completed when it holds no failure, otherwise failed or with no way to know
 * whether its prompt ran, as its failure says; only the driver owner runs it.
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
        public TurnFailure|null $failure = null,
    ) {}
}
