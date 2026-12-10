<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * One state on an actor's stack. Its own values (a count, a list, a step) are its public properties, stored with its
 * frame and filled again when it is built; it changes them itself as it hears hooks and events.
 */
abstract class ActorState extends StateReceiver
{
    /**
     * The actor whose stack holds the state, filled when it is built or pushed; never stored with its values.
     */
    public string $actorId = '';

    /**
     * The receivers that answer after the state on its frame, in order.
     *
     * @return list<Behaviour>
     */
    public function behaviours(): array
    {
        return [];
    }

    /**
     * Whether the state is done, so the stack lets it go.
     */
    public function isFinished(): bool
    {
        return false;
    }

    // ----------[ Lifecycle ]----------

    /**
     * What the state yields when it is pushed onto a stack.
     *
     * @return iterable<mixed>
     */
    public function onEnter(): iterable
    {
        return [];
    }

    /**
     * What the state yields when it is removed from a stack.
     *
     * @return iterable<mixed>
     */
    public function onExit(): iterable
    {
        return [];
    }
}
