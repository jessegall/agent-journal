<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\MoveBusyTurn;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(MoveBusyTurnCommand::class)]
final readonly class MoveBusyTurnHandler extends CommandHandler
{
    /**
     * Has the agent say where its turn goes on.
     */
    public function handle(MoveBusyTurnCommand $command, Agent $agent): void
    {
        $agent->moveBusyTurn($command->data);
    }
}
