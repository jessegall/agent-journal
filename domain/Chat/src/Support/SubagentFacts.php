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
     * The driver, the model and how hard that thinks, with what it is there for.
     */
    public static function of(AgentContract $agent, string $driver): string
    {
        return self::lineOf([$driver], $agent);
    }

    /**
     * The same, with behind the driver that it runs on the user's own computer when it does.
     */
    public static function withPlace(AgentContract $agent, string $driver): string
    {
        $place = AgentPlaceBadge::of($agent)->map(static fn (BadgeData $badge): string => $badge->label);

        return self::lineOf([$driver, ...$place], $agent);
    }

    /**
     * The line that starts with what the agent runs on.
     *
     * @param  list<string>  $places
     * @param  AgentContract  $agent
     * @return string
     */
    private static function lineOf(array $places, AgentContract $agent): string
    {
        return implode(' · ', [...$places, $agent->model->label(), $agent->effort->label(), ...$agent->role]);
    }
}
