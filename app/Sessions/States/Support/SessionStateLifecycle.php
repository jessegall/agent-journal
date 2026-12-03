<?php

declare(strict_types=1);

namespace App\Sessions\States\Support;

use App\Agents\Models\AgentStackRow;
use App\Sessions\Events\SessionOpened;
use App\States\Data\StackTarget;
use App\States\Mutations\StatePush;
use App\States\StackTransaction;
use App\States\StateTypes;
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
        private StateTypes $types,
        private StatePush $push,
        private SessionBaseStates $baseStates,
    ) {}

    /**
     * Opens the stack for the session named by a start.
     */
    public function openFor(SessionOpened $event): void
    {
        $this->open($event->stackTarget());
    }

    /**
     * Opens the stack on its base states, the profile state at the bottom, or leaves the one a racing start opened
     * first.
     */
    public function open(StackTarget $target): void
    {
        $this->transaction->assertOpen($target);

        $states = $this->baseStates->statesFor($target);
        $frames = $this->baseStates->framesFor($states);
        $created = AgentStackRow::create($target, $frames, $this->types->ticking());
        $row = AgentStackRow::findLockedAuthorizedFor($target);
        $row->frames->checkBottom();

        if ($created) {
            foreach ($states as $state) {
                foreach ($state->initialChildren() as $child) {
                    $this->push->push($target, $row, $child);
                }
            }
        }
    }

    public function close(StackTarget $target): void
    {
        $this->transaction->assertOpen($target);

        $agentStack = AgentStackRow::findLockedAuthorizedFor($target);
        $agentStack->closeAt(CarbonImmutable::now());
    }
}
