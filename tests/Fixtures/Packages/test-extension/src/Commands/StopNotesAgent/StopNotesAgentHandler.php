<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StopNotesAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\TestExtension\Data\StopNotesAgentData;

#[Handles(StopNotesAgentCommand::class)]
final readonly class StopNotesAgentHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Stops the agent's turn, for who may stop that agent.
     */
    public function handle(StopNotesAgentData $data): void
    {
        $this->agents->stop($data->agent);
    }
}
