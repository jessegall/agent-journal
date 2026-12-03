<?php

declare(strict_types=1);

namespace App\Agents\Commands\HoldAgentStack;

use App\Agents\Exceptions\StackMissing;
use App\Agents\Models\AgentStackRow;
use App\Bus\Contracts\CommandHandler;
use Carbon\CarbonImmutable;

final readonly class HoldAgentStackHandler implements CommandHandler
{
    /**
     * @throws StackMissing
     */
    public function handle(HoldAgentStackCommand $command): void
    {
        $stacks = AgentStackRow::query()->acrossEveryAgent()->forTarget($command->target);

        $agentStack = AgentStackRow::findLockedKeptFor($stacks, $command->target);
        $agentStack->holdForInvestigation(CarbonImmutable::now());
    }
}
