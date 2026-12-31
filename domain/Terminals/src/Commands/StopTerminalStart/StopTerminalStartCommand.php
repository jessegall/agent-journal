<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StopTerminalStart;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Ends the start that waits for the chat, until a user writes in it again.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class StopTerminalStartCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
