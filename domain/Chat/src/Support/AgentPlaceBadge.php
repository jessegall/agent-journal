<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\BadgeData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * The badge that says an agent runs on the user's own computer; an agent in the journal's containers has none.
 */
final class AgentPlaceBadge
{
    /**
     * Local for an agent on a driver of the user's machine, also for a subagent such a driver started itself.
     *
     * @param  AgentContract  $agent
     * @return Option<BadgeData>
     */
    public static function of(AgentContract $agent): Option
    {
        if (! is_a($agent->driver, TerminalDriver::class, true)) {
            return new None();
        }

        return new Some(new BadgeData(__('chat.agent_place.local'), __('chat.agent_place.local_hint')));
    }
}
