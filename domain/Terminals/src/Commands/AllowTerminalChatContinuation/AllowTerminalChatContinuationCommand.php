<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AllowTerminalChatContinuation;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Lets the terminal that requested it take up the owner's offline terminal chat.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class AllowTerminalChatContinuationCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public AllowTerminalChatContinuationData $data,
    ) {}
}
