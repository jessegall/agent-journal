<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Enums\AgentLocation;
use Domain\Core\Agents\Enums\DriverHost;

/**
 * What a child agent runs on, in one line.
 */
final class StartedAgentFactWriter
{
    /**
     * What stands between two facts.
     */
    private const string SEPARATOR = ' · ';

    /**
     * The driver, the account it signs in with, the model and how hard that thinks, with what it is there for.
     *
     * @param  AgentContract  $agent
     * @param  string  $driver
     * @param  Option<string>  $account
     * @return string
     */
    public static function of(AgentContract $agent, string $driver, Option $account = new None()): string
    {
        return self::lineOf([$driver, ...$account], $agent);
    }

    /**
     * The same, with behind the account where and how it runs.
     *
     * @param  AgentContract  $agent
     * @param  string  $driver
     * @param  Option<string>  $account
     * @param  Option<class-string<Driver>>  $lastRunDriver
     * @return string
     */
    public static function withPlace(
        AgentContract $agent,
        string $driver,
        Option $account = new None(),
        Option $lastRunDriver = new None(),
    ): string {
        return self::lineOf([$driver, ...$account, ...self::placeOf($agent, $lastRunDriver)], $agent);
    }

    /**
     * The model and how hard that thinks, with where and how the agent runs in front of them, and behind them how many
     * commits its copy misses.
     *
     * @param  AgentContract  $agent
     * @param  Option<class-string<Driver>>  $lastRunDriver
     * @return string
     */
    public static function ofModel(AgentContract $agent, Option $lastRunDriver = new None()): string
    {
        $place = self::placeOf($agent, $lastRunDriver);

        return implode(self::SEPARATOR, [...$place, ...self::modelOf($agent), ...self::lagOf($agent)]);
    }

    /**
     * Where and how the agent runs.
     *
     * @param  AgentContract  $agent
     * @param  Option<class-string<Driver>>  $lastRunDriver
     * @return list<string>
     */
    private static function placeOf(AgentContract $agent, Option $lastRunDriver = new None()): array
    {
        $host = DriverHost::of($agent, $lastRunDriver)->map(static fn (DriverHost $host): string => $host->label());

        return [AgentLocation::of($agent)->label(), ...$host];
    }

    /**
     * The model and how hard it thinks.
     *
     * @param  AgentContract  $agent
     * @return list<string>
     */
    private static function modelOf(AgentContract $agent): array
    {
        return [$agent->modelLabel(), $agent->effort->label()];
    }

    /**
     * How many commits the agent's own copy of the project misses; none for one that misses none.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    private static function lagOf(AgentContract $agent): Option
    {
        return $agent->commitsBehind()->map(
            static fn (int $commits): string => trans_choice('chat.pages.started_agents.behind', $commits),
        );
    }

    /**
     * The line that starts with what the agent runs on.
     *
     * @param  list<string>  $labels
     * @param  AgentContract  $agent
     * @return string
     */
    private static function lineOf(array $labels, AgentContract $agent): string
    {
        return implode(self::SEPARATOR, [...$labels, ...self::modelOf($agent), ...$agent->role]);
    }
}
