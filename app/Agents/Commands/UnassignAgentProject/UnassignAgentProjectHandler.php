<?php

declare(strict_types=1);

namespace App\Agents\Commands\UnassignAgentProject;

use App\Agents\AgentProjectService;
use App\Agents\Commands\CancelSessionStart\CancelSessionStartCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Values\AgentProjectReceipt;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Values\NoProject;
use Generator;

#[AtomicChildren('The stop request and the placement change are recorded together.')]
final readonly class UnassignAgentProjectHandler implements CommandHandler
{
    public function __construct(private AgentProjectService $projects) {}

    /**
     * @return Generator<int, StopAgentCommand|CancelSessionStartCommand, mixed, AgentProjectReceipt>
     */
    public function handle(UnassignAgentProjectCommand $command): Generator
    {
        return yield from $this->projects->change(
            $command->agentId,
            new NoProject(),
            $command->seenRevision,
            $command->seenChangeId,
            $command->dispatchedBy(),
        );
    }
}
