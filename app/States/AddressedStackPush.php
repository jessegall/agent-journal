<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRow;
use App\States\Data\StackTarget;
use App\States\Exceptions\FrameNotHeld;
use App\States\Exceptions\StackTargetRefused;
use App\States\Mutations\StatePush;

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
        $this->statePush->push($target, $this->runningStackOf($target), $state);
    }

    /**
     * Pushes the state unless the running stack of the target already holds a frame of it, so attaching work twice
     * leaves one frame of it.
     */
    public function pushOnce(StackTarget $target, AgentState $state): void
    {
        $stack = $this->runningStackOf($target);

        if (! $this->restorer->restore($stack->frames, $stack->target)->holds($state)) {
            $this->statePush->push($target, $stack, $state);
        }
    }

    /**
     * Takes the live frame of the state off the running stack of the target as done, such as a Resume ends a hold.
     *
     * @throws FrameNotHeld when the stack holds no live frame of the state
     */
    public function release(StackTarget $target, AgentState $state): void
    {
        $this->statePush->release($target, $this->runningStackOf($target), $state);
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
     * The target's stack row, locked, once the stack transaction is open and the target's session runs.
     */
    private function runningStackOf(StackTarget $target): AgentStackRow
    {
        $this->transaction->assertOpen($target);
        $this->assertRunning($target);

        return AgentStackRow::findLockedAuthorizedFor($target);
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
