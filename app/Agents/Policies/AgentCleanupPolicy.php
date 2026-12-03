<?php

declare(strict_types=1);

namespace App\Agents\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Agents\Models\Agent;

/**
 * The owner's maintenance of agents: inspecting their sessions and runtimes, steering and recovering them, running key
 * scripts, changing their project, and keeping account starts.
 */
final readonly class AgentCleanupPolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return Agent::class;
    }
}
