<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\WithdrawTerminalChatContinuation;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Ends the wait of one terminal to take up an offline terminal chat.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class WithdrawTerminalChatContinuationCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  string  $secretDigest  of the terminal that no longer waits
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public string $secretDigest,
    ) {}
}
