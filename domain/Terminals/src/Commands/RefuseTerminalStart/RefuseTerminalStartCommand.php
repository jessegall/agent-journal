<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RefuseTerminalStart;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Keeps why the journal would not start the agent of a closed terminal, so it is not asked again.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RefuseTerminalStartCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public string $reason,
    ) {}
}
