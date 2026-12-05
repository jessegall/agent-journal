<?php

declare(strict_types=1);

namespace App\Agents\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;

/**
 * Ordinary work on agents, navigation included, and retiring another agent; that nobody retires itself is the
 * retirement's own invariant.
 */
final readonly class AgentPolicy implements Policy
{
    public const array AGENT_ACCESSES = [
        AccessType::Read,
        AccessType::Create,
        AccessType::Edit,
        AccessType::Delete,
        AccessType::Admin,
    ];

    public const array CLEANUP_ACCESSES = [
        AccessType::InspectAgentCleanup,
        AccessType::CreateAgentCleanup,
        AccessType::ChangeAgentCleanup,
        AccessType::RunAgentCleanup,
    ];

    public static function model(): string
    {
        return Agent::class;
    }
}
