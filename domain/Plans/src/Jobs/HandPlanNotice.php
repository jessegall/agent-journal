<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Plans\Models\Plan;

/**
 * Delivers the plan state's notice to its recipient.
 */
final readonly class HandPlanNotice implements Job
{
    public function __construct(public string $agentActorId, public string $planId, public string $line) {}

    /**
     * Holds the line for the agent until its next hook.
     */
    public function handle(AgentsApi $agents): void
    {
        $record = RecordReference::to(Plan::class, $this->planId);

        $agents->startWith(new RecordNotice($this->agentActorId, $record, $this->line));
    }
}
