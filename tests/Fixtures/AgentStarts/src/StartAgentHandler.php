<?php

declare(strict_types=1);

namespace Tests\Fixtures\AgentStarts\src;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * The handler of the one command, which makes the agent it starts.
 */
final readonly class StartAgentHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * The agent it made.
     */
    public function handle(CreateAgentData $data): AgentResource
    {
        return $this->commands->dispatch(new CreateAgentCommand('an-account', $data));
    }
}
