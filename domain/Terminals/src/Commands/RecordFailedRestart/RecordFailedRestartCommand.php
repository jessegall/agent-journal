<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordFailedRestart;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Records why a terminal that ended to start again did not come back.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordFailedRestartCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public UpdateFailure $failure,
    ) {}
}
