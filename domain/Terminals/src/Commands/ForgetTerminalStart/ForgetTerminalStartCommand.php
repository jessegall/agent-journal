<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ForgetTerminalStart;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Forgets that work waits for the chat of a closed terminal to start.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class ForgetTerminalStartCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
