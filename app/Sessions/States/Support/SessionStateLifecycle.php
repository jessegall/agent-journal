<?php

declare(strict_types=1);

namespace App\Sessions\States\Support;

use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Data\StackTarget;
use App\States\Mutations\StatePush;
use App\States\StackTransaction;
use App\States\StateTypeRegistryCache;
use Carbon\CarbonImmutable;

/**
 * The life of a session's states: its stack opens on its base states, the profile state at the bottom, and closes when
 * the session ends. Only a session's start does this, so it reads the stack through the explicit authorized query,
 * not the caller's own.
 */
final readonly class SessionStateLifecycle
{
    public function __construct(
        private StackTransaction $transaction,
        private StateTypeRegistryCache $types,
        private StatePush $push,
        private SessionBaseStateFactory $baseStates,
    ) {}

    /**
     * Opens the stack on its base states, the profile state at the bottom, or leaves the one a racing start opened
     * first.
     */
    public function open(StackTarget $target): void
    {
        $this->transaction->assertOpen($target);

        $states = $this->baseStates->statesFor($target);
        $frames = $this->baseStates->framesFor($states);
        $created = AgentStackRecord::create($target, $frames, $this->types->ticking());
        $record = AgentStackRecordResolver::locking()->openAuthorizedFor($target)->resolve();
        $record->frames->assertBottom();

        if ($created) {
            foreach ($states as $state) {
                foreach ($state->initialChildren() as $child) {
                    $this->push->push($target, $record, $child);
                }
            }
        }
    }

    public function close(StackTarget $target): void
    {
        $this->transaction->assertOpen($target);

        $closedAt = CarbonImmutable::now();

        // A session reserved but never started has no stack yet.
        AgentStackRecordResolver::locking()->activeAuthorizedFor($target)->resolve()->forAll(fn (AgentStackRecord $stack) => $stack->closeAt($closedAt));
    }
}
