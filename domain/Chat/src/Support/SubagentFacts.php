<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Http\Data\BadgeData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * What a subagent runs on, in one line.
 */
final class SubagentFacts
{
    /**
     * What stands between two facts.
     */
    private const string SEPARATOR = ' · ';

    /**
     * The driver, the model and how hard that thinks, with what it is there for.
     */
    public static function of(AgentContract $agent, string $driver): string
    {
        return self::lineOf([$driver], $agent);
    }

    /**
     * The same, with behind the driver that it runs on the user's own machine when it does.
     */
    public static function withPlace(AgentContract $agent, string $driver): string
    {
        return self::lineOf([$driver, ...self::placeOf($agent)], $agent);
    }

    /**
     * The model and how hard that thinks, in front of them that it runs on the user's own machine when it does.
     */
    public static function ofModel(AgentContract $agent): string
    {
        return implode(self::SEPARATOR, [...self::placeOf($agent), ...self::modelOf($agent)]);
    }

    /**
     * That the agent runs on the user's own machine; none for one that does not.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    private static function placeOf(AgentContract $agent): Option
    {
        return AgentPlaceBadge::of($agent)->map(static fn (BadgeData $badge): string => $badge->label);
    }

    /**
     * The model and how hard it thinks.
     *
     * @param  AgentContract  $agent
     * @return list<string>
     */
    private static function modelOf(AgentContract $agent): array
    {
        return [$agent->model->label(), $agent->effort->label()];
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
        return implode(self::SEPARATOR, [...$places, ...self::modelOf($agent), ...$agent->role]);
    }
}
