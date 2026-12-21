<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartLocalSubagentAgain;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Has the parent's terminal start a subagent again whose program ended, on the session it was in.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[Atomic]
final readonly class StartLocalSubagentAgainCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
