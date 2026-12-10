<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\StatePush;
use App\Deprecated\States\Exceptions\StackTargetRefused;
use App\Deprecated\States\StackTransaction;
use App\Deprecated\States\AgentState;

/**
 * Pushes a state onto the running stack of an actor work is addressed to, inside the caller's stack transaction; a
 * guessed, ended or mismatched target is refused.
 *
 * @deprecated
 */
final readonly class AddressedStackPush
{
    use ResolvesTargetStacks;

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

        return $this->pushableStackOf($target);
    }

    /**
     * Refuses a target whose session is not running.
     */
    private function assertRunning(StackTarget $target): void
    {
        $session = AgentSessionResolver::option($target->sessionId)->resolve();
        $isRunning = $session->filter(fn (AgentSession $candidate) => $candidate->isActiveFor($target))->isDefined();

        if (! $isRunning) {
            throw StackTargetRefused::forTarget($target->description());
        }
    }
}
