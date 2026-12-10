<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine;

use App\Deprecated\Access\Contracts\EngineTargetAccess;
use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Exceptions\StackTargetRefused;
use App\Deprecated\States\StackTransaction;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\States\Engine\StatePush;

/**
 * The engine's pushes: inside the handler's transaction, only onto the target its grant covers, with the target's
 * session read and held running before the stack is locked, then through the one shared push.
 *
 * @deprecated
 */
final readonly class EngineStackPusher
{
    use ResolvesTargetStacks;

    public function __construct(
        private StackTransaction $transaction,
        private EngineTargetAccess $access,
        private StatePush $statePush,
        private StateTypeCatalogue $types,
    ) {}

    public function push(StackTarget $target, AgentState $state): void
    {
        $this->transaction->assertOpen($target);
        $this->access->assertTargetGranted($target);

        $agentSession = AgentSessionResolver::one($target->sessionId)->locked()->resolve();

        if (! $agentSession->isActive()) {
            throw StackTargetRefused::forTarget($target->description());
        }

        $record = $this->pushableStackOf($target);
        $this->statePush->push($target, $record, $state);
    }

    /**
     * Saves the stack's frames again when a listener changed a state's own values, under the caller's stack
     * transaction, so the next restore hands them back.
     */
    public function keepValues(StackTarget $target, AgentStack $stack): void
    {
        $this->transaction->assertOpen($target);
        $after = $stack->records();

        $this->lockedActiveStackOf($target)
            ->filterNot(fn (AgentStackRecord $record) => $record->frames->hasSameValuesAs($after))
            ->forAll(fn (AgentStackRecord $record) => $record->saveFrames($after, $this->types->ticking()));
    }
}
