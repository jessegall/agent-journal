<?php

declare(strict_types=1);

namespace App\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Models\Agents\Agent;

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
