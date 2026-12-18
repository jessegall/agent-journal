<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DeleteTerminalChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Takes a chat out of its terminal, so its agent goes on in the journal's containers.
 *
 * @extends TerminalCommand<null>
 */
#[Atomic]
final readonly class DeleteTerminalChatCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
