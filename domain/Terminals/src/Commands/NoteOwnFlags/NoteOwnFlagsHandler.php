<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\NoteOwnFlags;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(NoteOwnFlagsCommand::class)]
final readonly class NoteOwnFlagsHandler extends CommandHandler
{
    /**
     * Marks the chat.
     */
    public function handle(TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->noteOwnFlags();

        return $terminalChat;
    }
}
