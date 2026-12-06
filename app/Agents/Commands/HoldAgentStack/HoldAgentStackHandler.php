<?php

declare(strict_types=1);

namespace App\Agents\Commands\HoldAgentStack;

use App\Agents\Exceptions\StackMissing;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class HoldAgentStackHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private AgentStackRecordResolver $agentStackRecordResolver) {}

    /**
     * @throws StackMissing
     */
    public function handle(HoldAgentStackCommand $command): void
    {
        $agentStack = $this->agentStackRecordResolver->lockedForHold($command->target)->resolve();
        $agentStack->holdForInvestigation(CarbonImmutable::now());
    }
}
