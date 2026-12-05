<?php

declare(strict_types=1);

namespace App\States;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Agents\Policies\AgentPolicy;
use App\States\Contracts\Work\UserStack as UserStackContract;
use App\States\Data\StackTarget;

/**
 * Pushes a state onto a running agent's stack for the user of this request, such as a message they want answered. The
 * agent stays the target, its frames stay, and the change runs in the caller's stack transaction under the stack's row
 * lock.
 */
final readonly class UserStack implements UserStackContract
{
    public function __construct(
        private CurrentAuthorizer $authorizer,
        private AddressedStackPush $addressed,
    ) {}

    public function push(StackTarget $target, AgentState $state): void
    {
        $this->authorizer->authorize(AgentPolicy::class, Agent::class, AccessType::ChangeAgentCleanup);
        $this->addressed->push($target, $state);
    }
}
