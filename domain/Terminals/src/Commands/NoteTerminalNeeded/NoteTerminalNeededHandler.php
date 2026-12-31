<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\NoteTerminalNeeded;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(NoteTerminalNeededCommand::class)]
final readonly class NoteTerminalNeededHandler extends CommandHandler
{
    /**
     * Marks the chat.
     *
     * @param  NoteTerminalNeededCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(NoteTerminalNeededCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $terminalChat->needTerminal();

        return $terminalChat->asResource();
    }
}
