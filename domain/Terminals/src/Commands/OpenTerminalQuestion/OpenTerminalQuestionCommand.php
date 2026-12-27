<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\OpenTerminalQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Keeps what the driver of a terminal asks its user there, so the chat says that it waits.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class OpenTerminalQuestionCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public string $question,
    ) {}
}
