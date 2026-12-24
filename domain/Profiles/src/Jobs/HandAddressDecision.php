<?php

declare(strict_types=1);

namespace Domain\Profiles\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Profiles\Models\AddressRequest;

/**
 * Gives an agent the line on what a user decided about the addresses it requested, and starts a turn for it.
 */
final readonly class HandAddressDecision implements Job
{
    public function __construct(public string $agentActorId, public string $requestId, public string $line) {}

    /**
     * Passes the line to the agent.
     */
    public function handle(AgentsApi $agents): void
    {
        $record = RecordReference::to(AddressRequest::class, $this->requestId);

        $agents->startWith(new RecordNotice($this->agentActorId, $record, $this->line));
    }
}
