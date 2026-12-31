<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportCutOffTurn;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;

#[Handles(ReportCutOffTurnCommand::class)]
final readonly class ReportCutOffTurnHandler extends CommandHandler
{
    /**
     * Reports that the turn of the agent was cut off.
     */
    public function handle(ReportCutOffTurnCommand $command, TerminalChat $terminalChat): TerminalChat
    {
        $terminalChat->reportCutOffTurn($command->cause);

        return $terminalChat;
    }
}
