<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\WantTerminalStart;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Keeps that work waits for the agent of a closed terminal, for the next program of its machine to start it.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class WantTerminalStartCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
