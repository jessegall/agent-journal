<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTerminalMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Data\TerminalMachineData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(RecordTerminalMachineCommand::class)]
final readonly class RecordTerminalMachineHandler extends CommandHandler
{
    /**
     * Keeps the mark of the chat's machine.
     *
     * @param  RecordTerminalMachineCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(RecordTerminalMachineCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $machine = TerminalMachineData::from([
            'machineMark' => $command->machineMark,
            'machineName' => $command->machineName,
            'machineStart' => $command->machineStart,
        ]);

        $terminalChat->recordMachine($machine);

        return $terminalChat->asResource();
    }
}
