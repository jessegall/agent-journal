<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RequestTerminalChatContinuation;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Requests to take up an offline terminal chat from a terminal, which waits for the chat's owner to allow it.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RequestTerminalChatContinuationCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public RequestTerminalChatContinuationData $data,
    ) {}
}
