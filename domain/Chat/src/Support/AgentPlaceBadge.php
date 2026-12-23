<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Http\Data\BadgeData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Support\AgentFacts;

/**
 * The badge that says an agent runs on the user's own computer; an agent in the journal's containers has none.
 */
final class AgentPlaceBadge
{
    /**
     * Local for an agent on the user's machine, a headless subagent there and a subagent such a driver started itself.
     *
     * @param  AgentContract  $agent
     * @return Option<BadgeData>
     */
    public static function of(AgentContract $agent): Option
    {
        return AgentFacts::placeOf($agent)->map(static fn (string $place): BadgeData => BadgeData::from([
            'label' => $place,
            'hint' => __('chat.agent_place.local_hint'),
        ]));
    }
}
