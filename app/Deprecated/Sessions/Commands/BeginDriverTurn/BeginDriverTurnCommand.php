<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\BeginDriverTurn;

use App\Deprecated\Sessions\SessionCommand;

/**
 * The turn is handed to the ready generation, before its prompt is written; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class BeginDriverTurnCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public string $generation,
    ) {}
}
