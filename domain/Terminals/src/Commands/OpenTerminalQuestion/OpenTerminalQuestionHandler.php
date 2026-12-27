<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\OpenTerminalQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(OpenTerminalQuestionCommand::class)]
final readonly class OpenTerminalQuestionHandler extends CommandHandler
{
    /**
     * Keeps the question on the chat.
     */
    public function handle(OpenTerminalQuestionCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->openQuestion($command->question);

        return $terminalChat;
    }
}
