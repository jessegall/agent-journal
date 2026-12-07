<?php

declare(strict_types=1);

namespace App\Agents\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use Illuminate\Auth\Access\Response;

/**
 * Ordinary work on agents, navigation included, and retiring another agent: nobody retires itself.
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

    /**
     * Retiring an agent needs the grant, which Gate::before checks, and is never the caller retiring itself.
     */
    public function delete(Actor $caller, Agent $agent): Response
    {
        if (ActorReference::of($caller)->isSameAs(ActorReference::of($agent))) {
            return Response::deny('An agent never retires itself.');
        }

        return Response::allow();
    }
}
