<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RenewTerminalChatConnection;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Keeps a terminal chat connected a while longer after a sign from its program.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RenewTerminalChatConnectionCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
