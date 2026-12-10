<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\FinishDriverTurn;

use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\SessionCommand;

/**
 * The turn the generation runs ended: completed when it holds no failure, otherwise failed or with no way to know
 * whether its prompt ran, as its failure says; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class FinishDriverTurnCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public string $generation,
        public TurnFailure|null $failure = null,
    ) {}
}
