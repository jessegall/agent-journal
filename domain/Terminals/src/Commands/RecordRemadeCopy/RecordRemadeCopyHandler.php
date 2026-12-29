<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordRemadeCopy;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(RecordRemadeCopyCommand::class)]
final readonly class RecordRemadeCopyHandler extends CommandHandler
{
    /**
     * Has the chat count its new copy.
     */
    public function handle(RecordRemadeCopyCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->recordRemadeCopy();

        return $terminalChat;
    }
}
