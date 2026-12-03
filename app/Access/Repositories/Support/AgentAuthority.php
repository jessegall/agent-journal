<?php

declare(strict_types=1);

namespace App\Access\Repositories\Support;

use App\Access\Contracts\AgentAuthority as AgentAuthorityContract;
use App\Access\Contracts\TargetAuthorizer;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Assignments\Exceptions\AssignmentRefused;
use App\Assignments\Policies\AssignmentRecipientPolicy;
use App\Records\Models\AssignmentRecord;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Support\ActorReference;
use App\Support\Lifecycle\AgentLocks;

/**
 * Reads an agent's authority to give out work: a main agent that is not retired has it.
 */
final readonly class AgentAuthority implements AgentAuthorityContract
{
    public function __construct(private AgentLocks $lifecycle, private TargetAuthorizer $authorizer) {}

    public function requireDispatcher(string $agentId): void
    {
        $caller = ActorReference::ofClass(Agent::class, $agentId);

        try {
            $this->lifecycle->lockShared($agentId);
        } catch (AgentNotAvailable $retired) {
            throw AssignmentRefused::forCaller($caller, $retired);
        }

        $dispatch = [AccessType::Delegate];

        if ($this->authorizer->filterActions(
            $caller,
            AssignmentRecipientPolicy::class,
            AssignmentRecord::class,
            $dispatch,
        ) === []) {
            throw AssignmentRefused::forCaller($caller);
        }
    }
}
