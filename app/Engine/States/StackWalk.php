<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Contracts\RemindsAtStop;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Enums\ToolRuleType;

/**
 * Walks an actor's states from the top for one hook or event, each frame's state first and then its behaviours, and
 * stops after the first frame that allowed or refused; at a session start it notes who may read the lines given.
 */
final class StackWalk
{
    /**
     * The hook method of each receiver class per hook type, found once per worker; empty for a class that answers none.
     *
     * @var array<class-string, array<string, array{}|array{method: string, includesSubagents: bool}>>
     */
    private static array $hookMethods = [];

    public function __construct(private readonly CurrentWalk $walk) {}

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

        $this->walk->during(fn () => $this->callFrames($result, $states, $handler, $input));

        $result->refuseStopWithReminders();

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
     * Gives the input to each frame from the top down, until one allowed or refused.
     *
     * @param  WalkResult  $result
     * @param  list<ActorState>  $states
     * @param  string|HookType  $handler
     * @param  object  $input
     */
    private function callFrames(WalkResult $result, array $states, string|HookType $handler, object $input): void
    {
        foreach ($states as $state) {
            if (self::isReceiver($state, $result)) {
                $this->callFrame($result, $state, $handler, $input);
            }

            if ($result->finishFrame()) {
                return;
            }
        }
    }

    /**
     * Whether the state still gets the input: one that is not finished, and after a reminder for an agent that wants to
     * stop only one that reminds too.
     */
    private static function isReceiver(ActorState $state, WalkResult $result): bool
    {
        return ! $state->isFinished() && (! $result->hasStopReminders() || $state instanceof RemindsAtStop);
    }

    /**
     * Gives the input to the state and its behaviors, then to each child they started with it, entered first.
     */
    private function callFrame(WalkResult $result, ActorState $state, string|HookType $handler, object $input): void
    {
        $receivers = [$state, ...$state->behaviours()];

        foreach ($receivers as $receiver) {
            $this->callReceiver($result, $receiver, $handler, $input);
        }

        foreach ($result->takePendingChildren() as $child) {
            $child->actorId = $state->actorId;

            $entered = $this->enter($child);

            $result->addStartedChild(new StartedChild($child, $entered));

            $this->callFrame($result, $child, $handler, $input);
        }
    }

    /**
     * The rules of the receiver for the tool, and then its method for the input; an event a receiver has no method of its
     * own for reaches its onEvent.
     */
    private function callReceiver(
        WalkResult $result,
        StateReceiver $receiver,
        string|HookType $handler,
        object $input,
    ): void {
        $isToolRequest = $input instanceof HookCall && $input->isOf(HookType::ToolRequested);

        if ($isToolRequest && $receiver instanceof ToolRuleSource) {
            $this->applyRules($result, $receiver, $input);
        }

        $reflector = Reflector::of($receiver);
        $method = self::methodFor($reflector, $handler, $input)->filter($reflector->hasPublicInstanceMethod(...));

        foreach ($method as $name) {
            $this->addYields($result, $receiver, $receiver->{$name}($input));

            return;
        }

        $isEventForAnyReceiver = $input instanceof BusMessage && $receiver instanceof AnyEventReceiver;

        if ($isEventForAnyReceiver) {
            $this->addYields($result, $receiver, $receiver->onEvent($input));
        }
    }

    /**
     * Applies the rules of the receiver that are about the tool of the call, and has it let go of the texts once the
     * agent has them.
     */
    private function applyRules(
        WalkResult $result,
        StateReceiver&ToolRuleSource $receiver,
        HookCall $call,
    ): void {
        $keys = [];

        foreach ($receiver->toolRules(ToolCaller::ofCall($call)) as $rule) {
            if (! $rule->appliesTo($call)) {
                continue;
            }

            $keys = [...$keys, ...$rule->key];

            // The agent got the texts there were with the response before.
            if (! $call->hasResponse() || $rule->type->isNot(ToolRuleType::Text)) {
                $result->applyRule($rule, $call);
            }
        }

        // A call that got its response before let the agent have only the texts there were then.
        $given = $call->givenTextKeys->map(array_intersect($keys, ?))->map(array_values(...))->getOrElse($keys);

        if ($receiver instanceof ToolTextSource && $given !== []) {
            $result->add($receiver, new OnDelivery(static fn (): iterable => $receiver->releaseTexts($given)));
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
     * @param  object  $input
     * @return Option<string>
     */
    private static function methodFor(Reflector $reflector, string|HookType $handler, object $input): Option
    {
        if ($handler instanceof HookType) {
            $isSubagentTool = $input instanceof HookCall && $input->isSubagentTool();

            return self::hookMethodOf($reflector, $handler, $isSubagentTool);
        }

        return new Some($handler);
    }

    /**
     * The name of the receiver's method marked as answering the hook type; none when it answers none, or leaves out the
     * tools of subagents and the call is about one.
     *
     * @param  Reflector<object>  $reflector
     * @param  HookType  $type
     * @param  bool  $isSubagentTool
     * @return Option<string>
     */
    private static function hookMethodOf(Reflector $reflector, HookType $type, bool $isSubagentTool): Option
    {
        $found = self::$hookMethods[$reflector->name()][$type->value] ??= self::findHookMethod($reflector, $type);

        if ($found === [] || ($isSubagentTool && ! $found['includesSubagents'])) {
            return None::create();
        }

        return new Some($found['method']);
    }

    /**
     * The receiver's method marked for the hook type, with whether it reaches the tools of subagents; empty when none
     * is.
     *
     * @param  Reflector<object>  $reflector
     * @param  HookType  $type
     * @return array{}|array{method: string, includesSubagents: bool}
     */
    private static function findHookMethod(Reflector $reflector, HookType $type): array
    {
        foreach ($reflector->methods() as $method) {
            foreach ($method->findAttribute(Hook::class) as $hook) {
                if ($hook->type === $type) {
                    return [
                        'method' => $method->name(),
                        'includesSubagents' => $hook->includesSubagents,
                    ];
                }
            }
        }

        return [];
    }
}
