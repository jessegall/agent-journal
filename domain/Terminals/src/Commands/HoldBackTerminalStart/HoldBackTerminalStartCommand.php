<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\HoldBackTerminalStart;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Says that the Journal CLI on the machine of a waiting chat is too old to start its agent.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class HoldBackTerminalStartCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
