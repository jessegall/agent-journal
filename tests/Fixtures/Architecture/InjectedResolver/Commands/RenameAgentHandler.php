<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\InjectedResolver\Commands;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;

/**
 * A handler that reads its agent through a static maker call: the scan finds it.
 */
final readonly class RenameAgentHandler
{
    /**
     * The agent the command renames.
     */
    public function agentOf(string $id): Agent
    {
        return AgentResolver::forSettings($id)->one()->resolve();
    }
}
