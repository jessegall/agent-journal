<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Http\Data\BadgeData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * What a subagent runs on, in one line.
 */
final class SubagentFacts
{
    /**
     * The driver, that it runs on the user's own computer when it does, the model and how hard that thinks, with what it is
     * there for.
     */
    public static function of(AgentContract $agent, string $driver): string
    {
        $place = AgentPlaceBadge::of($agent)->map(static fn (BadgeData $badge): string => $badge->label);

        return implode(' · ', [
            $driver,
            ...$place,
            $agent->model->label(),
            $agent->effort->label(),
            ...$agent->role,
        ]);
    }
}
