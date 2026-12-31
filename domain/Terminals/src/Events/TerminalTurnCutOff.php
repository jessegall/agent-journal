<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Terminals\Enums\CutOffCause;

/**
 * The turn of an agent in a terminal was cut off.
 */
final readonly class TerminalTurnCutOff implements BusMessage
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public CutOffCause $cause = CutOffCause::SignInRefused,
    ) {}
}
