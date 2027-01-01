<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Enums\AgentLocation;
use Domain\Core\Agents\Enums\DriverHost;

/**
 * What an agent runs on, in the words every page shows: its program, where and how that runs, its model and how
 * hard that thinks.
 */
final class AgentFactWriter
{
    /**
     * What stands between two facts.
     */
    public const string SEPARATOR = ' · ';

    /**
     * All of it in one line.
     *
     * @param  AgentContract  $agent
     * @param  Option<class-string<Driver>>  $lastRunDriver
     * @return string
     */
    public static function lineOf(AgentContract $agent, Option $lastRunDriver = new None()): string
    {
        return implode(self::SEPARATOR, [
            self::programOf($agent),
            AgentLocation::of($agent)->label(),
            ...DriverHost::of($agent, $lastRunDriver)->map(static fn (DriverHost $host): string => $host->label()),
            $agent->modelLabel(),
            $agent->effort->label(),
        ]);
    }

    /**
     * The name of the program it runs on, such as Claude Code.
     */
    private static function programOf(AgentContract $agent): string
    {
        $provider = $agent->driver::provider();

        return new $provider()->label();
    }
}
