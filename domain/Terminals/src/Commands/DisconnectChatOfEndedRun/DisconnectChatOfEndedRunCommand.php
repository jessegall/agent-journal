<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DisconnectChatOfEndedRun;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Marks a terminal chat offline because its run ended, unless the chat went on in another run meanwhile.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[Atomic]
final readonly class DisconnectChatOfEndedRunCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public string $endedRunId,
    ) {}
}
