<?php

declare(strict_types=1);

namespace App\Agents\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;

/**
 * Ordinary work on agents, navigation included, and retiring another agent: nobody retires itself.
 */
final readonly class AgentPolicy implements Policy
{
    public const array AGENT_ACCESSES = [
        AccessType::View,
        AccessType::Create,
        AccessType::Update,
        AccessType::Delete,
        AccessType::Admin,
    ];

    public static function model(): string
    {
        return Agent::class;
    }
}
