<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\FailLateStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Models\AgentStart;

#[Handles(FailLateStartCommand::class)]
final readonly class FailLateStartHandler extends CommandHandler
{
    /**
     * Fails the start unless it came through at the last moment.
     */
    public function handle(FailLateStartCommand $command, AgentStart $agentStart): bool
    {
        $failure = StartFailureData::from(['reason' => $command->reason]);

        return $agentStart->failWhenLate($failure);
    }
}
