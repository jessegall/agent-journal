<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Contracts\TerminalDriver;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * What an agent runs on, in the words every page shows: its program, where and how that runs, its model and how
 * hard that thinks.
 */
final class AgentFacts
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
            self::placeOf($agent),
            self::wayOf($agent),
            $agent->model->label(),
            $agent->effort->label(),
        ]);
    }

    /**
     * Where the agent works: on the user's own machine or in a container of the journal.
     */
    public static function placeOf(AgentContract $agent): string
    {
        if ($agent->worksInAgentContainer) {
            return __('agents.facts.container');
        }

        return __('agents.facts.local');
    }

    /**
     * How the agent runs: inside the program of its parent, in a terminal the user can type in, or without one.
     */
    public static function wayOf(AgentContract $agent): string
    {
        return match (true) {
            $agent->isNative => __('agents.facts.native'),
            is_a($agent->driver, TerminalDriver::class, true) => __('agents.facts.terminal'),
            default => __('agents.facts.headless'),
        };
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
