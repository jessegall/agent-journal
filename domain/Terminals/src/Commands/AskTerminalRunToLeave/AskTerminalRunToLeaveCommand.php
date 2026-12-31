<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AskTerminalRunToLeave;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Has the program that runs without a terminal end, after its turn or with its turn stopped, so a terminal takes over.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class AskTerminalRunToLeaveCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public bool $stopsTurn,
    ) {}
}
