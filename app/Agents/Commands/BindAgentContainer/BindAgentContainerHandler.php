<?php

declare(strict_types=1);

namespace App\Agents\Commands\BindAgentContainer;

use App\Agents\AgentContainerHandoff;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\RoutineCommandScope;
use App\Sessions\Models\SessionTurn;

#[RunContext(CommandEntry::DriverWorker, 'routine turn handoff')]
final readonly class BindAgentContainerHandler implements CommandHandler
{
    public function __construct(
        private AgentContainerHandoff $handoff,
        private RoutineCommandScope $routine,
    ) {}

    public function handle(BindAgentContainerCommand $command): bool
    {
        $accepted = $this->handoff->run(
            $command->sessionId,
            $command->turnId,
            fn (SessionTurn $turn): bool => $turn->bindContainer($command->containerId),
        );

        $this->routine->recordDecision($command, $accepted);

        return $accepted;
    }
}
