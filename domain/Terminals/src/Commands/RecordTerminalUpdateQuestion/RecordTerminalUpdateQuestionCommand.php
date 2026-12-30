<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTerminalUpdateQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Enums\UpdateQuestion;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Records that a terminal shows the question about newer files, or closed it.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordTerminalUpdateQuestionCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public UpdateQuestion $question,
    ) {}
}
