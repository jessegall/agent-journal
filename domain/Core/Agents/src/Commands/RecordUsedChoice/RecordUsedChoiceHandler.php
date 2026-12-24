<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordUsedChoice;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(RecordUsedChoiceCommand::class)]
final readonly class RecordUsedChoiceHandler extends CommandHandler
{
    /**
     * Has the agent keep the choice.
     */
    public function handle(RecordUsedChoiceCommand $command, Agent $agent): void
    {
        $agent->takeChoice($command->choice, $command->inboxId, $command->firstMessageId);
    }
}
