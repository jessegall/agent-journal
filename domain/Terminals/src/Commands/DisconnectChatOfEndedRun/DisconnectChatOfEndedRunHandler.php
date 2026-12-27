<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DisconnectChatOfEndedRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Generator;

#[Handles(DisconnectChatOfEndedRunCommand::class)]
final readonly class DisconnectChatOfEndedRunHandler extends CommandHandler
{
    /**
     * Disconnects the chat when it is still connected on the run that ended, as seen on the locked chat.
     *
     * @param  DisconnectChatOfEndedRunCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, DisconnectTerminalChatCommand, mixed, TerminalChat>
     */
    public function handle(DisconnectChatOfEndedRunCommand $command, TerminalChat $terminalChat): Generator
    {
        foreach (MachineAgent::query()->forRun($command->endedRunId)->option() as $run) {
            $run->markEnded();
        }

        if ($terminalChat->isConnectedOn($command->endedRunId)) {
            yield new DisconnectTerminalChatCommand($command->terminalChatId);
        }

        return $terminalChat;
    }
}
