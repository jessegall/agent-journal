<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordStartFailure;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Records why the program of a closed terminal's agent could not go on, which holds off another try.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordStartFailureCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public string $reason,
    ) {}
}
