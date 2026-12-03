<?php

declare(strict_types=1);

namespace App\Agents\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Agents\Models\Agent;

/**
 * Who may set an agent's dispatch rights: only the owner holds the access, so the grants decide.
 */
final readonly class AgentDispatchSettingsPolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return Agent::class;
    }
}
