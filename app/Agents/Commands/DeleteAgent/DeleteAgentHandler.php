<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeleteAgent;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Support\Lifecycle\AgentLockService;
use Carbon\CarbonImmutable;
use Generator;

#[AtomicChildren('An agent is retired and marked deleted together, or not at all.')]
final readonly class DeleteAgentHandler implements CommandHandler
{
    public function __construct(private AgentLockService $locks) {}

    /**
     * @return Generator<int, RetireAgentCommand, mixed, null>
     */
    public function handle(DeleteAgentCommand $command): Generator
    {
        yield new RetireAgentCommand($command->agentId);

        $agent = $this->locks->lockExclusive($command->agentId);

        if (! $agent->isDeleted()) {
            $agent->deleteAt(CarbonImmutable::now());
        }

        return null;
    }
}
