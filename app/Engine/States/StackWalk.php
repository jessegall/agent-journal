<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Engine\Shell\Lines\AllowedLineMatcher;
use App\Engine\Shell\Lines\RefusedLineMatcher;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Contracts\AgentLine;
use App\Engine\States\Contracts\AgentLineKeeper;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Contracts\HeldToTalk;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Data\SharedRefusalData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Enums\ToolRuleType;
use App\Engine\States\Exceptions\StateRefused;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * Walks an actor's states from the top for one hook or event, each frame's state first and then its behaviours, down to
 * the last one, whatever a frame above it answered.
 */
#[Scoped]
final class StackWalk
{
    /**
     * The tool of the journal that starts a command as a process.
     */
    private const string PROCESS_TOOL = 'processes_start';

    /**
     * The hook method of each receiver class per hook type, found once per worker; empty for a class that answers none.
     *
     * @var array<class-string, array<string, Option<string>>>
     */
    private static array $hookMethods = [];

    public function __construct(
        private readonly CurrentWalk $walk,
        private readonly Journal $journal,
        private readonly AllowedLineMatcher $allowedLines,
        private readonly RefusedLineMatcher $refusedLines,
    ) {}

    /**
     * Passes the input to every state, from the top down.
     *
     * @param  list<ActorState>  $states  the stack, top first
     * @param  string|HookType  $handler
     * @param  object  $input
     * @return WalkResult
     */
    public function requestStates(array $states, string|HookType $handler, object $input): WalkResult
    {
        return $this->requestWithin($this->walk->during(...), $states, $handler, $input);
    }

    /**
     * Begins a walk for hook calls that come one after the other, so the states read what they need once for all of them.
     */
    public function begin(): void
    {
        $this->walk->begin();
    }

    /**
     * Gives the states the next hook call of the walk that began.
     *
     * @param  list<ActorState>  $states  the newest first
     * @param  HookCall  $call
     * @return WalkResult
     */
    public function requestNext(array $states, HookCall $call): WalkResult
    {
        return $this->requestWithin($this->walk->goOn(...), $states, HookType::from($call->event), $call);
    }

    /**
     * Closes the walk, as what its states yielded may change what they read.
     */
    public function close(): void
    {
        $this->walk->close();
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
     * Passes the input to every state within the walk that the method runs, and gives what they answered.
     *
     * @param  Closure(Closure(): void): mixed  $walk
     * @param  list<ActorState>  $states
     * @param  string|HookType  $handler
     * @param  object  $input
     * @return WalkResult
     */
    private function requestWithin(
        Closure $walk,
        array $states,
        string|HookType $handler,
        object $input,
    ): WalkResult {
        $result = new WalkResult();
        $handled = $input;

        if ($input instanceof HookCall) {
            $result = new WalkResult($input->givenDecision);
            $handled = $input->withEmptyRoom();
        }

        $walk(fn () => $this->callFrames($result, $states, $handler, $handled));

        $result->settle();

        $result->isHeld = $input instanceof HookCall && array_any($states, self::isHolding(...));

        return $result;
    }

    /**
     * Whether the state holds the agent to talking.
     */
    private static function isHolding(ActorState $state): bool
    {
        return $state instanceof HeldToTalk && $state->isHeldToTalk();
    }

    /**
     * Gives the input to each frame from the top down, but for one that is finished.
     *
     * @param  WalkResult  $result
     * @param  list<ActorState>  $states
     * @param  string|HookType  $handler
     * @param  object  $input
     */
    private function callFrames(WalkResult $result, array $states, string|HookType $handler, object $input): void
    {
        foreach ($states as $state) {
            if (! $state->isFinished()) {
                $this->callFrame($result, $state, $handler, $input);
            }

            $result->finishFrame();
        }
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
        $method = self::methodFor($reflector, $handler)->filter($reflector->hasPublicInstanceMethod(...));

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
        // The decision was given with the response, and so were the texts: only whoever has some of those is asked.
        if ($call->hasResponse() && (! $receiver instanceof ToolTextSource || ! $call->hasGivenTexts())) {
            return;
        }

        $keys = [];

        foreach ($receiver->toolRules(ToolCaller::ofCall($call)) as $rule) {
            if (! $rule->appliesTo($call) || $this->isAllowedLine($rule, $call) || ! $this->hasRoomFor($rule, $call)) {
                continue;
            }

            // A refusal has a key of its own, which lets go of no text.
            if ($rule->type->is(ToolRuleType::Text)) {
                $keys = [...$keys, ...$rule->key];
            }

            if (! $call->hasResponse()) {
                $result->applyRule($rule, $call);

                $this->refuseCommands($result, $rule, $call);
            }
        }

        // A call that got its response before let the agent have the texts there were then, also those the card lost since.
        $given = $call->givenTextKeys->getOrElse($keys);

        if ($receiver instanceof ToolTextSource && $given !== []) {
            $result->add($receiver, new OnDelivery(static fn (): iterable => $receiver->releaseTexts($given)));
        }
    }

    /**
     * Whether the rule names the only commands a line may run and the line of the call keeps to them.
     */
    private function isAllowedLine(ToolRuleData $rule, HookCall $call): bool
    {
        if ($rule->type->isNot(ToolRuleType::AllowedCommands) || $call->hasResponse()) {
            return false;
        }

        foreach ($call->requestedLine() as $line) {
            return $this->allowedLines->allows($line, $rule->allowedCommands);
        }

        return false;
    }

    /**
     * Refuses the line of the call for each command the rule refuses that it runs.
     */
    private function refuseCommands(WalkResult $result, ToolRuleData $rule, HookCall $call): void
    {
        if ($rule->type->isNot(ToolRuleType::RefusedCommands) || ! $this->runsLine($call)) {
            return;
        }

        $names = $call->toolName->map(JournalTool::nameOf(...))
            ->map(static fn (string $name): array => [ToolRuleData::TOOL_NAME => $name])
            ->getOrElse([]);

        foreach ($call->requestedLine() as $line) {
            foreach ($this->refusedLines->refusalsOf($line, $rule->refusedCommands) as $refused) {
                $response = $refused->shared
                    ->map(static fn (SharedRefusalData $shared): StateResponse => StateResponse::denyTogether(
                        $shared->naming($names),
                    ))
                    ->getOrCall(static fn (): StateResponse => StateResponse::deny($refused->reason));

                $result->addResponse($response);
            }
        }
    }

    /**
     * Whether the call runs a shell line, in the shell of the driver or as a process.
     */
    private function runsLine(HookCall $call): bool
    {
        foreach ($call->toolName->filter(JournalTool::isNamed(...)) as $name) {
            return JournalTool::nameOf($name) === self::PROCESS_TOOL;
        }

        return $call->toolType->is(ToolType::Shell);
    }

    /**
     * Whether the answer to the call has room for the text of the rule. A refusal always has it, and so has a text the
     * agent got with an answer that was given before.
     */
    private function hasRoomFor(ToolRuleData $rule, HookCall $call): bool
    {
        if ($rule->type->isNot(ToolRuleType::Text) || $call->hasResponse()) {
            return true;
        }

        return $call->room->take($rule->textFor($call)->get());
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
            $taken = $this->takenFrom($yielded, $receiver);

            $result->add($receiver, $taken);
        }
    }

    /**
     * The message that keeps the line for the agent of the state that yielded it; a behavior gives none.
     */
    private function commandOfLine(StateReceiver $receiver, AgentLine $line): BusMessage
    {
        if (! $receiver instanceof ActorState) {
            throw StateRefused::strangeYield($receiver::class, $line::class);
        }

        foreach ($this->journal->extensions()->implementing(AgentLineKeeper::class)->make() as $keeper) {
            return $line->commandFor($receiver->actorId, $keeper);
        }

        throw StateRefused::strangeYield($receiver::class, $line::class);
    }

    /**
     * The name of the method that handles the input: the one marked for a hook type, or the one named for an event.
     *
     * @param  Reflector<object>  $reflector
     * @param  string|HookType  $handler
     * @return Option<string>
     */
    private static function methodFor(Reflector $reflector, string|HookType $handler): Option
    {
        if ($handler instanceof HookType) {
            return self::hookMethodOf($reflector, $handler);
        }

        return new Some($handler);
    }

    /**
     * The name of the receiver's method marked as answering the hook type; none when it answers none.
     *
     * @param  Reflector<object>  $reflector
     * @param  HookType  $type
     * @return Option<string>
     */
    private static function hookMethodOf(Reflector $reflector, HookType $type): Option
    {
        return self::$hookMethods[$reflector->name()][$type->value] ??= self::findHookMethod($reflector, $type);
    }

    /**
     * The receiver's method marked for the hook type, looked up among all of its methods.
     *
     * @param  Reflector<object>  $reflector
     * @param  HookType  $type
     * @return Option<string>
     */
    private static function findHookMethod(Reflector $reflector, HookType $type): Option
    {
        foreach ($reflector->methods() as $method) {
            foreach ($method->findAttribute(Hook::class) as $hook) {
                if ($hook->type === $type) {
                    return new Some($method->name());
                }
            }
        }

        return new None();
    }

    /**
     * What the yielded value asks to be done.
     */
    private function takenFrom(mixed $yielded, StateReceiver $receiver): mixed
    {
        if (! $yielded instanceof AgentLine) {
            return $yielded;
        }

        return $this->commandOfLine($receiver, $yielded);
    }
}
