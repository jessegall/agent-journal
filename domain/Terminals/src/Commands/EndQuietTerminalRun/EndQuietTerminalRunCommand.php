<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndQuietTerminalRun;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Ends the run of a terminal chat that has stayed quiet past its connection, looked at again on the locked chat.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[Atomic]
final readonly class EndQuietTerminalRunCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  Option<string>  $witnessId
     * @param  Option<string>  $machineMark
     * @param  Option<string>  $machineStart
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public Option $witnessId = new None(),
        public Option $machineMark = new None(),
        public Option $machineStart = new None(),
    ) {}
}
