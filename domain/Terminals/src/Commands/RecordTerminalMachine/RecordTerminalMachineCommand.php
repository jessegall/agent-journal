<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTerminalMachine;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Keeps what names the machine of a terminal that did not say so when it started.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordTerminalMachineCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  string  $machineMark
     * @param  Option<string>  $machineName  none when the terminal gave no name
     * @param  Option<string>  $machineStart
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public string $machineMark,
        public Option $machineName = new None(),
        public Option $machineStart = new None(),
    ) {}
}
