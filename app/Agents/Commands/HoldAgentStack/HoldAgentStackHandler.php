<?php

declare(strict_types=1);

namespace App\Agents\Commands\HoldAgentStack;

use App\Agents\Exceptions\StackMissing;
use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\CommandHandler;
use Carbon\CarbonImmutable;

final readonly class HoldAgentStackHandler implements CommandHandler
{
    /**
     * @throws StackMissing
     */
    public function handle(HoldAgentStackCommand $command): void
    {
        $stacks = AgentStackRecord::query()->acrossEveryAgent()->forTarget($command->target);

        $agentStack = AgentStackRecord::findLockedKeptFor($stacks, $command->target);
        $agentStack->holdForInvestigation(CarbonImmutable::now());
    }
}
