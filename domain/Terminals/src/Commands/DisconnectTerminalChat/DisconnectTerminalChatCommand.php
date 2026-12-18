<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DisconnectTerminalChat;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Marks a terminal chat offline once its program closed or gave no sign for a while.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class DisconnectTerminalChatCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
