<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use Spatie\LaravelData\Data;

/**
 * The agent and journal session one stack belongs to.
 *
 * @deprecated
 */
final class StackTarget extends Data
{
    public function __construct(
        public readonly string $agentId,
        public readonly string $sessionId,
    ) {}

    public function isSameAs(self $other): bool
    {
        return $this->agentId === $other->agentId && $this->sessionId === $other->sessionId;
    }

    /**
     * The agent the stack belongs to, as an actor.
     */
    public function actorReference(): ActorReference
    {
        return ActorReference::ofClass(Agent::class, $this->agentId);
    }

    /**
     * The stack named in words, for a message: agent 1, session 10.
     */
    public function description(): string
    {
        return "agent {$this->agentId}, session {$this->sessionId}";
    }
}
