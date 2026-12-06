<?php

declare(strict_types=1);

namespace App\States;

use App\Access\Contracts\EngineTargetAccess;
use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Data\StackTarget;
use App\States\Exceptions\StackTargetRefused;
use App\States\Mutations\StatePush;

/**
 * The engine's pushes: inside the handler's transaction, only onto the target its grant covers, with the target's
 * session read and held running before the stack is locked, then through the one shared push.
 */
final readonly class EngineStackPusher
{
    public function __construct(
        private StackTransaction $transaction,
        private EngineTargetAccess $access,
        private StatePush $statePush,
        private StackRestorer $restorer,
        private StateTypeRegistryCache $types,
    ) {}

    public function push(StackTarget $target, AgentState $state): void
    {
        $this->transaction->assertOpen($target);
        $this->access->assertTargetGranted($target);

        $agentSession = AgentSessionResolver::locking()->oneById($target->sessionId)->resolve();

        if (! $agentSession->isActive()) {
            throw StackTargetRefused::forTarget($target->description());
        }

        $record = AgentStackRecordResolver::locking()->openAuthorizedFor($target)->resolve();
        $this->statePush->push($target, $record, $state);
    }

    /**
     * The explicit top-pop outside a walk; a closed stack is left as it is.
     */
    public function popExposed(StackTarget $target): void
    {
        $this->transaction->assertOpen($target);
        $this->access->assertTargetGranted($target);
        $record = AgentStackRecordResolver::locking()->authorizedRecordFor($target)->resolve();

        if (! $record->isActive()) {
            return;
        }

        $before = $this->restorer->restore($record->frames, $record->target);
        $after = $before->withoutExposedInactive();

        if ($after->frameIds() === $before->frameIds()) {
            return;
        }

        $this->statePush->settle($target, $record, $before, $after);
    }

    /**
     * Saves the stack's frames again when a listener changed a state's own values, under the caller's stack
     * transaction, so the next restore hands them back.
     */
    public function keepValues(StackTarget $target, AgentStack $stack): void
    {
        $this->transaction->assertOpen($target);
        $after = $stack->records();

        AgentStackRecordResolver::locking()->activeAuthorizedFor($target)->resolve()
            ->filter(fn (AgentStackRecord $record) => ! $record->frames->hasSameValuesAs($after))
            ->forAll(fn (AgentStackRecord $record) => $record->saveFrames($after, $this->types->ticking()));
    }
}
