<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRow;
use App\States\Data\StackTarget;
use App\States\Exceptions\FrameNotHeld;
use App\States\Exceptions\StackTargetRefused;
use App\States\Mutations\StatePush;
use App\Support\StackTransaction;

/**
 * Pushes a state onto the running stack of an actor work is addressed to, inside the caller's stack transaction; a
 * guessed, ended or mismatched target is refused.
 */
final readonly class AddressedStackPush
{
    public function __construct(
        private StackTransaction $transaction,
        private StatePush $statePush,
        private StackRestorer $restorer,
    ) {}

    public function push(StackTarget $target, AgentState $state): void
    {
        $this->transaction->assertOpen($target);

        $this->assertRunning($target);
        $stack = AgentStackRow::findLockedAuthorizedFor($target);
        $this->statePush->push($target, $stack, $state);
    }

    /**
     * Takes the live frame of the state off the running stack of the target as done, such as a Resume ends a hold.
     *
     * @throws FrameNotHeld when the stack holds no live frame of the state
     */
    public function release(StackTarget $target, AgentState $state): void
    {
        $this->transaction->assertOpen($target);

        $this->assertRunning($target);
        $this->statePush->release($target, AgentStackRow::findLockedAuthorizedFor($target), $state);
    }

    /**
     * @param  list<AgentStackRow>  $stacks
     */
    public function offer(array $stacks, AgentState $state): void
    {
        $restored = array_map(
            fn (AgentStackRow $stack) => $this->restorer->restore($stack->frames, $stack->target),
            $stacks,
        );

        foreach ($restored as $stack) {
            if (! $stack->isResting()) {
                return;
            }
        }

        $stack = $stacks[0] ?? null;

        if ($stack === null) {
            return;
        }

        $target = $stack->target;
        $this->transaction->assertOpen($target);
        $this->statePush->push($target, $stack, $state);
    }

    /**
     * Refuses a target whose session is not running.
     */
    private function assertRunning(StackTarget $target): void
    {
        $session = AgentSession::query()
            ->whereKey($target->sessionId)
            ->ofAgent($target->agentId)
            ->first();

        if ($session === null || ! $session->isActive()) {
            throw StackTargetRefused::forTarget($target->description());
        }
    }
}
