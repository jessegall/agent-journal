<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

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
        return implode(' · ', [$driver, $agent->model->label(), $agent->effort->label(), ...$agent->role]);
    }
}
