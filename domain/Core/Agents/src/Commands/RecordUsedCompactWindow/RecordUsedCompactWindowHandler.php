<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordUsedCompactWindow;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(RecordUsedCompactWindowCommand::class)]
final readonly class RecordUsedCompactWindowHandler extends CommandHandler
{
    /**
     * Has the agent keep the window.
     */
    public function handle(RecordUsedCompactWindowCommand $command, Agent $agent): void
    {
        $agent->takeCompactWindow($command->window, $command->isChosen);
    }
}
