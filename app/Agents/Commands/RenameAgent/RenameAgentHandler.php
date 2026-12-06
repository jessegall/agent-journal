<?php

declare(strict_types=1);

namespace App\Agents\Commands\RenameAgent;

use App\Bus\Contracts\CommandHandler;
use App\Support\Lifecycle\AgentLockService;

final readonly class RenameAgentHandler implements CommandHandler
{
    public function __construct(private AgentLockService $agents) {}

    public function handle(RenameAgentCommand $command): void
    {
        $agent = $this->agents->lockExclusive($command->agentId);
        $agent->rename($command->name);
    }
}
