<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Plugins\Models\PluginProposal;

/**
 * Gives an agent what became of the plugin it proposed, and a turn to go on with it.
 */
final readonly class HandPluginDecision implements Job
{
    public function __construct(public string $agentActorId, public string $proposalId, public string $line) {}

    /**
     * Passes the line to the agent.
     */
    public function handle(AgentsApi $agents): void
    {
        $record = RecordReference::to(PluginProposal::class, $this->proposalId);

        $agents->startWith(new RecordNotice($this->agentActorId, $record, $this->line));
    }
}
