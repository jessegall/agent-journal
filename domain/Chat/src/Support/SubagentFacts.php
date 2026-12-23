<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Support\AgentFacts;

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
     * The same, with behind the driver where and how it runs.
     */
    public static function withPlace(AgentContract $agent, string $driver): string
    {
        return self::lineOf([$driver, ...self::placeOf($agent)], $agent);
    }

    /**
     * The model and how hard that thinks, with where and how the agent runs in front of them.
     */
    public static function ofModel(AgentContract $agent): string
    {
        return implode(self::SEPARATOR, [...self::placeOf($agent), ...self::modelOf($agent)]);
    }

    /**
     * Where and how the agent runs.
     *
     * @param  AgentContract  $agent
     * @return list<string>
     */
    private static function placeOf(AgentContract $agent): array
    {
        return [AgentFacts::placeOf($agent), AgentFacts::wayOf($agent)];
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
