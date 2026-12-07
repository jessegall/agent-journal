<?php

declare(strict_types=1);

namespace App\States;

use App\Access\Exceptions\ActorNotAllowed;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\States\Contracts\Work\UserStack as UserStackContract;
use App\States\Data\StackTarget;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Pushes a state onto a running agent's stack for the user of this request, such as a message they want answered. The
 * agent stays the target, its frames stay, and the change runs in the caller's stack transaction under the stack's row
 * lock.
 */
final readonly class UserStack implements UserStackContract
{
    public function __construct(
        private Gate $authorizer,
        private AddressedStackPush $addressed,
    ) {}

    public function push(StackTarget $target, AgentState $state): void
    {
        if ($this->authorizer->denies(AccessType::ChangeAgentCleanup->ability(), Agent::class)) {
            throw ActorNotAllowed::to(AccessType::ChangeAgentCleanup, 'agent');
        }

        $this->addressed->push($target, $state);
    }
}
