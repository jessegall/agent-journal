<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\NoteTerminalNeeded;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Keeps that the agent of a chat needed its terminal for a tool.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class NoteTerminalNeededCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
