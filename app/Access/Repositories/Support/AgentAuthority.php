<?php

declare(strict_types=1);

namespace App\Access\Repositories\Support;

use App\Access\Contracts\AgentAuthority as AgentAuthorityContract;
use App\Access\Contracts\TargetAuthorizer;
use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Assignments\Exceptions\AssignmentRefused;
use App\Records\Models\AssignmentRecord;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Support\Lifecycle\AgentLockService;

/**
 * Reads an agent's authority to give out work: a main agent that is not retired has it.
 */
final readonly class AgentAuthority implements AgentAuthorityContract
{
    public function __construct(private AgentLockService $lifecycle, private TargetAuthorizer $authorizer) {}

    public function requireDispatcher(string $agentId): void
    {
        $caller = ActorReference::ofClass(Agent::class, $agentId);

        try {
            $this->lifecycle->lockShared($agentId);
        } catch (AgentNotAvailable $retired) {
            throw AssignmentRefused::forCaller($caller, $retired);
        }

        if (! $this->authorizer->isAuthorizedForModel($caller, AssignmentRecord::class, AccessType::Delegate)) {
            throw AssignmentRefused::forCaller($caller);
        }
    }
}
