<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Data\StackTarget;
use App\States\Exceptions\StackTargetRefused;
use App\States\Mutations\StatePush;
use PhpOption\Option;

/**
 * Pushes a state onto the running stack of an actor work is addressed to, inside the caller's stack transaction; a
 * guessed, ended or mismatched target is refused.
 */
final readonly class AddressedStackPush
{
    public function __construct(
        private StackTransaction $transaction,
        private StatePush $statePush,
    ) {}

    public function push(StackTarget $target, AgentState $state): void
    {
        $this->statePush->push($target, $this->runningStackOf($target), $state);
    }

    /**
     * The target's stack row, locked, once the stack transaction is open and the target's session runs.
     */
    private function runningStackOf(StackTarget $target): AgentStackRecord
    {
        $this->transaction->assertOpen($target);
        $this->assertRunning($target);

        return AgentStackRecordResolver::openAuthorizedFor($target)->locked()->resolve();
    }

    /**
     * Refuses a target whose session is not running.
     */
    private function assertRunning(StackTarget $target): void
    {
        $session = AgentSessionResolver::forAgentWithId($target->agentId, $target->sessionId)->optional()->resolve();

        if ($this->hasNoActiveSession($session)) {
            throw StackTargetRefused::forTarget($target->description());
        }
    }

    /** @param  \PhpOption\Option<*>  $session */
    private function hasNoActiveSession(Option $session): bool
    {
        return $session->isEmpty() || ! $session->get()->isActive();
    }
}
