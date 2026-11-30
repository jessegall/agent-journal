<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetProjectAccess;

use App\Agents\AgentProjectService;
use App\Agents\Commands\CancelSessionStart\CancelSessionStartCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Values\AgentProjectReceipt;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use Generator;

#[AtomicChildren('The stop request and the saved project access are recorded together.')]
final readonly class SetProjectAccessHandler implements CommandHandler
{
    public function __construct(private AgentProjectService $projects) {}

    /**
     * @return Generator<int, StopAgentCommand|CancelSessionStartCommand, mixed, AgentProjectReceipt>
     */
    public function handle(SetProjectAccessCommand $command): Generator
    {
        return yield from $this->projects->setAccess(
            $command->agentId,
            $command->edit,
            $command->seenRevision,
            $command->dispatchedBy(),
        );
    }
}
