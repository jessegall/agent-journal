<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Contracts\AnyEventReceiver;

/**
 * Walks an actor's states from the top for one hook or event. Each frame's state answers first, then its behaviours in
 * order, and the walk stops after the first frame that allowed or refused.
 */
final readonly class StackWalk
{
    /**
     * Passes the input to the states from the top down until one answers.
     *
     * @param  list<ActorState>  $states  the stack, top first
     * @return WalkResult
     */
    public function askStates(array $states, string $method, object $input): WalkResult
    {
        $result = new WalkResult();

        foreach ($states as $state) {
            $receivers = [
                $state,
                ...$state->behaviours(),
            ];

            foreach ($receivers as $receiver) {
                $this->callReceiver($result, $receiver, $method, $input);
            }

            if ($result->finishFrame()) {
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
        $this->addYields($result, $state, $state->onEnter());

        return $result;
    }

    /**
     * Leaves the state and gives back what it yields.
     */
    public function leave(ActorState $state): WalkResult
    {
        $result = new WalkResult();
        $this->addYields($result, $state, $state->onExit());

        return $result;
    }

    /**
     * The receiver's method for the input; an event a receiver has no method of its own for reaches its onEvent.
     */
    private function callReceiver(WalkResult $result, StateReceiver $receiver, string $method, object $input): void
    {
        $reflector = Reflector::of($receiver);

        if ($reflector->hasPublicInstanceMethod($method)) {
            $this->addYields($result, $receiver, $receiver->{$method}($input));

            return;
        }

        $isEventForAnyReceiver = $input instanceof BusMessage && $receiver instanceof AnyEventReceiver;

        if ($isEventForAnyReceiver) {
            $this->addYields($result, $receiver, $receiver->onEvent($input));
        }
    }

    /**
     * Takes what the receiver yielded into the result.
     *
     * @param  iterable<mixed>  $yields
     */
    private function addYields(WalkResult $result, StateReceiver $receiver, iterable $yields): void
    {
        foreach ($yields as $yielded) {
            $result->add($receiver, $yielded);
        }
    }
}
