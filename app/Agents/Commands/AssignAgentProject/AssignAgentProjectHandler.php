<?php

declare(strict_types=1);

namespace App\Agents\Commands\AssignAgentProject;

use App\Agents\AgentProjectService;
use App\Agents\Commands\CancelSessionStart\CancelSessionStartCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Values\AgentProjectReceipt;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use Generator;

#[AtomicChildren('The stop request and the placement change are recorded together.')]
final readonly class AssignAgentProjectHandler implements CommandHandler
{
    public function __construct(private AgentProjectService $projects) {}

    /**
     * @return Generator<int, StopAgentCommand|CancelSessionStartCommand, mixed, AgentProjectReceipt>
     */
    public function handle(AssignAgentProjectCommand $command): Generator
    {
        return yield from $this->projects->change(
            $command->agentId,
            $command->workspace,
            $command->seenRevision,
            $command->seenChangeId,
            $command->dispatchedBy(),
        );
    }
}
