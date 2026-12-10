<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RecordTurnThinking;

use App\Sessions\SessionCommand;

/**
 * A masked batch of the thinking the provider shows for the turn the generation runs, numbered in the order the
 * provider wrote it; only the driver owner runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class RecordTurnThinkingCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public string $generation,
        public int $sequence,
        public string $text,
    ) {}
}
