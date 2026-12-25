<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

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
     */
    public static function lineOf(AgentContract $agent): string
    {
        return implode(self::SEPARATOR, [
            self::programOf($agent),
            AgentLocation::of($agent)->label(),
            ...DriverHost::of($agent)->map(static fn (DriverHost $host): string => $host->label()),
            $agent->model->label(),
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
