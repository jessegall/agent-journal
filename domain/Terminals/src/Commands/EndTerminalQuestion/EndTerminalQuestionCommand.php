<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndTerminalQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Ends the question the driver of a terminal asked its user there.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class EndTerminalQuestionCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
