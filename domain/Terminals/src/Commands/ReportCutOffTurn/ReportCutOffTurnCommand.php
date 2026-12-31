<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportCutOffTurn;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Enums\CutOffCause;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Reports that the turn of the agent in a terminal was cut off.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class ReportCutOffTurnCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public CutOffCause $cause = CutOffCause::SignInRefused,
    ) {}
}
