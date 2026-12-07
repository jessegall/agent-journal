<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;
use App\Bus\Results\DefersUntilCommit;

/**
 * An agent's projects changed: it works in these projects from its next start, starting in the main one, or in
 * scratch when it has none; its records moved from the earlier owner when its main project changed.
 */
final readonly class AgentProjectsChanged implements AgentProjectEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<string>  $projectIds
     */
    public function __construct(
        public string $agentId,
        public string|null $mainProjectId,
        public array $projectIds,
        public string $previousOwnerKey,
    ) {}
}
