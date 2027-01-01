<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndQuietTerminalRun;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Ends the run of a terminal chat that has stayed quiet past its connection, looked at again on the locked chat.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[Atomic]
final readonly class EndQuietTerminalRunCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
