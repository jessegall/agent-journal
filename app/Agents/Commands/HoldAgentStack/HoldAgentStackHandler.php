<?php

declare(strict_types=1);

namespace App\Agents\Commands\HoldAgentStack;

use App\Agents\Exceptions\StackMissing;
use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

final readonly class HoldAgentStackHandler implements CommandHandler
{
    /**
     * @param  AgentStackRecordResolver<AgentStackRecord>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentStackRecordResolver $record,

    ) {}

    /**
     * @throws StackMissing
     */
    public function handle(HoldAgentStackCommand $command): void
    {
        $agentStack = $this->record->forTargetOfAnyAgent($command->target)->resolve();
        $agentStack->holdForInvestigation(CarbonImmutable::now());
    }
}
