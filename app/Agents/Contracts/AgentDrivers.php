<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Support\ActorReference;

/**
 * The last driver each agent ran, as the roster of agents shows it.
 */
interface AgentDrivers
{
    /**
     * The most recent session's driver for each agent.
     *
     * @param  list<ActorReference>  $actors
     * @return array<string, string> the last driver of each agent, keyed by its actor key
     */
    public function driversOf(array $actors): array;
}
