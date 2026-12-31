<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AllowTerminalRestart;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\AllowTerminalRestartData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Lets the terminal of a chat start its program again on another account, without its owner's yes, by a code that works
 * once.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class AllowTerminalRestartCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public AllowTerminalRestartData $data,
    ) {}
}
