<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\NoteOwnFlags;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Keeps that the terminal of a chat was started with flags of its own.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class NoteOwnFlagsCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
