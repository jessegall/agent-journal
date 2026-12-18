<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Enums\HookType;

/**
 * Walks an actor's states from the top for one hook or event, each frame's state first and then its behaviours, and
 * stops after the first frame that allowed or refused; at a session start it notes who may read the lines given.
 */
final readonly class StackWalk
{
    /**
     * Passes the input to the states from the top down until one answers.
     *
     * @param  list<ActorState>  $states  the stack, top first
     * @param  string|HookType  $handler
     * @param  object  $input
     * @return WalkResult
     */
    public function requestStates(array $states, string|HookType $handler, object $input): WalkResult
    {
        $result = new WalkResult();

        foreach ($states as $state) {
            if (! $state->isFinished()) {
                $this->callFrame($result, $state, $handler, $input);
            }

            if ($result->finishFrame()) {
                break;
            }
        }

        $result->settle();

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
     * Gives the input to the state and its behaviors, then to each child they started with it, entered first.
     */
    private function callFrame(WalkResult $result, ActorState $state, string|HookType $handler, object $input): void
    {
        $receivers = [
            $state,
            ...$state->behaviours(),
        ];

        foreach ($receivers as $receiver) {
            $this->callReceiver($result, $receiver, $handler, $input);
        }

        foreach ($result->takeChildrenToStart() as $child) {
            $entered = $this->enter($child);

            $result->addStartedChild(new StartedChild($child, $entered));

            $this->callFrame($result, $child, $handler, $input);
        }
    }

    /**
     * The receiver's method for the input; an event a receiver has no method of its own for reaches its onEvent.
     */
    private function callReceiver(
        WalkResult $result,
        StateReceiver $receiver,
        string|HookType $handler,
        object $input,
    ): void {
        $reflector = Reflector::of($receiver);
        $method = self::methodFor($reflector, $handler);

        $isHandled = Option::fromText($method)->isDefined() && $reflector->hasPublicInstanceMethod($method);

        if ($isHandled) {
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
     * @param  WalkResult  $result
     * @param  StateReceiver  $receiver
     * @param  iterable<mixed>  $yields
     */
    private function addYields(WalkResult $result, StateReceiver $receiver, iterable $yields): void
    {
        foreach ($yields as $yielded) {
            $result->add($receiver, $yielded);
        }
    }

    /**
     * The name of the method that handles the input: the one marked for a hook type, or the one named for an event.
     *
     * @param  Reflector<object>  $reflector
     * @param  string|HookType  $handler
     * @return string
     */
    private static function methodFor(Reflector $reflector, string|HookType $handler): string
    {
        if ($handler instanceof HookType) {
            return self::hookMethodOf($reflector, $handler);
        }

        return $handler;
    }

    /**
     * The name of the receiver's method marked as answering the hook type; empty when it answers none.
     *
     * @param  Reflector<object>  $reflector
     * @param  HookType  $type
     * @return string
     */
    private static function hookMethodOf(Reflector $reflector, HookType $type): string
    {
        foreach ($reflector->methods() as $method) {
            $hook = $method->findAttribute(Hook::class);
            $isHandler = $hook->isDefined() && $hook->get()->type === $type;

            if ($isHandler) {
                return $method->name();
            }
        }

        return '';
    }
}
