<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndTerminalQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(EndTerminalQuestionCommand::class)]
final readonly class EndTerminalQuestionHandler extends CommandHandler
{
    /**
     * Ends the question of the chat, if one is open.
     */
    public function handle(TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->endQuestion();

        return $terminalChat;
    }
}
