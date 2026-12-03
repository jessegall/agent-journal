<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Models\AgentStackRow;
use App\States\Contracts\Work\AgentStacks as AgentStacksContract;
use App\States\Data\StackTarget;
use App\States\Mutations\StatePush;
use App\States\References\Exceptions\ActivationRefused;

/**
 * Pushes states onto an agent's stack, by its target, onto the acting actor's own stacks, or onto another actor's,
 * always inside the caller's stack transaction and under the stack's row lock.
 */
final readonly class AgentStacks implements AgentStacksContract
{
    public function __construct(
        private StackTransaction $transaction,
        private StackAccess $access,
        private StatePush $statePush,
        private CallerStackTargets $targets,
        private AddressedStackPush $addressed,
    ) {}

    /**
     * Puts a state on top of the stack in the caller's transaction; a state already on the stack keeps its place.
     */
    public function push(StackTarget $target, AgentState $state): void
    {
        $this->transaction->assertOpen($target);
        $this->access->assertTargetGranted($target);

        $this->statePush->push($target, AgentStackRow::findLockedFor($target), $state);
    }

    public function activate(StackTarget $target, AgentState $state): void
    {
        $this->transaction->assertOpen($target);
        $this->access->assertTargetGranted($target);

        if (! $this->statePush->push($target, AgentStackRow::findLockedFor($target), $state)->holdsLive($state)) {
            throw ActivationRefused::for($state, $target);
        }
    }

    public function lift(StackTarget $target, AgentState $state): void
    {
        $this->transaction->assertOpen($target);
        $this->access->assertTargetGranted($target);

        $this->statePush->lift($target, AgentStackRow::findLockedFor($target), $state);
    }

    public function activateForCaller(AgentState $state): void
    {
        foreach ($this->targets->ofCaller() as $target) {
            $this->activate($target, $state);
        }
    }

    public function liftForCaller(AgentState $state): void
    {
        foreach ($this->targets->ofCaller() as $target) {
            $this->lift($target, $state);
        }
    }

    public function pushFor(ActorReference $actor, AgentState $state): void
    {
        foreach ($this->targets->lockedRowsOf($actor) as $row) {
            $this->addressed->push($row->target, $state);
        }
    }

    public function pushForSession(StackTarget $target, AgentState $state): void
    {
        $this->addressed->push($target, $state);
    }

    public function pushOnceFor(ActorReference $actor, AgentState $state): void
    {
        foreach ($this->targets->lockedRowsOf($actor) as $row) {
            $this->addressed->pushOnce($row->target, $state);
        }
    }

    public function pushOnceForSession(StackTarget $target, AgentState $state): void
    {
        $this->addressed->pushOnce($target, $state);
    }

    public function releaseForSession(StackTarget $target, AgentState $state): void
    {
        $this->addressed->release($target, $state);
    }

    public function offerFor(ActorReference $actor, AgentState $state): void
    {
        $this->addressed->offer($this->targets->lockedRowsOf($actor), $state);
    }
}
