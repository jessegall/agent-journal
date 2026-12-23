<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * What an agent runs on, in the words every page shows: its program, where that works, its model and how hard that
 * thinks.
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
            ...self::placeOf($agent),
            ...self::startOf($agent),
            $agent->model->label(),
            $agent->effort->label(),
        ]);
    }

    /**
     * That the agent works on the user's own machine; none for one in the journal's containers.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    public static function placeOf(AgentContract $agent): Option
    {
        return Option::when(! $agent->worksInAgentContainer, static fn (): string => __('agents.facts.local'));
    }

    /**
     * That the program of its parent started the agent and runs it; none for one the journal started.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    private static function startOf(AgentContract $agent): Option
    {
        return Option::when($agent->isNative, static fn (): string => __('agents.facts.native'));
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
