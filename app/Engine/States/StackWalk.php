<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;

/**
 * Walks an actor's states from the top for one hook or event. Each frame's state answers first, then its behaviours in
 * order, and the walk stops after the first frame that allowed or refused.
 */
final readonly class StackWalk
{
    /**
     * The method every receiver is called with for an event.
     */
    public const string ANY_EVENT = 'onEvent';

    /**
     * Passes the input to the states from the top down until one answers.
     *
     * @param  list<ActorState>  $states  the stack, top first
     */
    public function listen(array $states, string $method, object $input): WalkResult
    {
        $result = new WalkResult();

        foreach ($states as $state) {
            $receivers = [
                $state,
                ...$state->behaviours(),
            ];

            foreach ($receivers as $receiver) {
                $this->request($result, $receiver, $method, $input);
            }

            if ($result->endFrame()) {
                break;
            }
        }

        return $result;
    }

    /**
     * Enters the state and gives back what it yields.
     */
    public function enter(ActorState $state): WalkResult
    {
        $result = new WalkResult();
        $this->gather($result, $state, $state->onEnter());

        return $result;
    }

    /**
     * Leaves the state and gives back what it yields.
     */
    public function leave(ActorState $state): WalkResult
    {
        $result = new WalkResult();
        $this->gather($result, $state, $state->onExit());

        return $result;
    }

    /**
     * The receiver's method for the input; an event a receiver has no method of its own for reaches its onEvent.
     */
    private function request(WalkResult $result, StateReceiver $receiver, string $method, object $input): void
    {
        $reflector = Reflector::of($receiver);

        if ($reflector->hasPublicInstanceMethod($method)) {
            $this->gather($result, $receiver, $receiver->{$method}($input));

            return;
        }

        if ($this->isMessageForAnyEvent($input, $reflector)) {
            $this->gather($result, $receiver, $receiver->{self::ANY_EVENT}($input));
        }
    }

    /**
     * Takes what the receiver yielded into the result.
     *
     * @param  iterable<mixed>  $yields
     */
    private function gather(WalkResult $result, StateReceiver $receiver, iterable $yields): void
    {
        foreach ($yields as $yielded) {
            $result->take($receiver, $yielded);
        }
    }

    /**
     * Whether the input is a bus message and the receiver answers any event.
     *
     * @param  Reflector<object>  $reflector
     *
     * @phpstan-assert-if-true =BusMessage $input
     */
    private function isMessageForAnyEvent(object $input, Reflector $reflector): bool
    {
        return $input instanceof BusMessage && $reflector->hasPublicInstanceMethod(self::ANY_EVENT);
    }
}
