<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Http\Data\BadgeData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Support\AgentFactWriter;

/**
 * The badge that says where an agent runs: on the user's own machine or in a container of the journal.
 */
final class AgentPlaceBadge
{
    /**
     * Local or Container, with a hint that says it in full.
     */
    public static function of(AgentContract $agent): BadgeData
    {
        return BadgeData::from([
            'label' => AgentFactWriter::placeOf($agent),
            'hint' => $agent->worksInAgentContainer
                ? __('chat.agent_place.container_hint')
                : __('chat.agent_place.local_hint'),
        ]);
    }
}
