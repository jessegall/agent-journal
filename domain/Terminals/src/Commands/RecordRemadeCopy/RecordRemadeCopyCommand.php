<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordRemadeCopy;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Records that the machine of a chat made its copy of the project anew.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordRemadeCopyCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
