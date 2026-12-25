<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentContract;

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
            self::placeOf($agent),
            ...self::wayOf($agent),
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
     * How the agent runs: inside the program of its main agent or in a terminal the user can type in; none for one that
     * runs without either, as that says nothing to a user.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    public static function wayOf(AgentContract $agent): Option
    {
        return match (true) {
            $agent->isNative => new Some(__('agents.facts.native')),
            is_a($agent->driver, TerminalDriver::class, true) => new Some(__('agents.facts.terminal')),
            default => new None(),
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
