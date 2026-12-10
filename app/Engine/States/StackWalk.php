<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * Walks an actor's states from the top for one hook or event: each frame's state answers first, then its behaviours in
 * order, and the walk stops after the first frame that allowed or denied.
 */
final readonly class StackWalk
{
    /**
     * @param  list<ActorState>  $states  the stack, top first
     */
    public function hear(array $states, string $method, object $input): WalkResult
    {
        $result = new WalkResult();

        foreach ($states as $state) {
            $receivers = [$state, ...$state->behaviours()];

            foreach ($receivers as $receiver) {
                $this->ask($result, $receiver, $method, $input);
            }

            if ($result->endFrame()) {
                break;
            }
        }

        return $result;
    }

    public function enter(ActorState $state): WalkResult
    {
        $result = new WalkResult();
        $this->gather($result, $state, $state->onEnter());

        return $result;
    }

    public function leave(ActorState $state): WalkResult
    {
        $result = new WalkResult();
        $this->gather($result, $state, $state->onExit());

        return $result;
    }

    private function ask(WalkResult $result, StateReceiver $receiver, string $method, object $input): void
    {
        if (method_exists($receiver, $method)) {
            $this->gather($result, $receiver, $receiver->{$method}($input));
        }
    }

    /**
     * @param  iterable<mixed>  $yields
     */
    private function gather(WalkResult $result, StateReceiver $receiver, iterable $yields): void
    {
        foreach ($yields as $yielded) {
            $result->take($receiver, $yielded);
        }
    }
}
