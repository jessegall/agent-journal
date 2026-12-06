<?php

declare(strict_types=1);

namespace App\Agents\Commands\BindAgentContainer;

use App\Agents\AgentContainerHandoff;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\SessionTurn;

final readonly class BindAgentContainerHandler implements CommandHandler
{
    public function __construct(private AgentContainerHandoff $handoff) {}

    public function handle(BindAgentContainerCommand $command): bool
    {
        return $this->handoff->run(
            $command->turnId,
            fn (SessionTurn $turn): bool => $turn->bindContainer($command->containerId),
        );
    }
}
