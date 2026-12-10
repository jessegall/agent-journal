<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Agents\Contracts\HookInput;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Projects\Contracts\Work\StackTransaction;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Engine\Engine\EnginePass;
use App\Deprecated\States\Engine\TickDelivery;
use App\Deprecated\States\HookReply;
use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\ScenarioTick;
use Tests\Deprecated\Support\Seeding\FixtureRequest;
use Tests\Deprecated\Support\Seeding\StateStack;
use Tests\Deprecated\Support\Seeding\SessionHook;

/**
 * One state on a real stack, bound to its frame: each step reaches it the way it does in the journal, a hook through
 * the agent's state machine, a fact through the dispatcher and a tick through an engine pass, and the check after it
 * asserts the state as the engine left it.
 */
final class StateHandle
{
    public function __construct(
        private readonly Application $app,
        private readonly FixtureRequest $requests,
        private readonly StateStack $stack,
        private readonly AgentState $state,
        private readonly string $frameId,
        private DriverCapability $driver,
    ) {}

    /**
     * Gives the steps in order and runs the check on the state after the last of them; no steps checks it as it is.
     *
     * @param  list<SessionHook|HookInput|Event|ScenarioTick>  $steps
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function steps(array $steps, Closure $validation): self
    {
        $before = $this->stack->stack();
        $reply = null;
        $lastStep = '';

        foreach ($steps as $step) {
            $reply = $this->deliver($step);
            $lastStep = class_basename($step);
        }

        $validation(new StateAssert($this->state, $this->frameId, $before, $this->stack->stack(), $reply, $lastStep));

        return $this;
    }

    /**
     * The session wants to edit the files at these paths.
     *
     * @param  string|list<string>  $paths
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function fileEdit(string|array $paths, Closure $validation): self
    {
        return $this->steps([SessionHook::fileEdit(...(array) $paths)], $validation);
    }

    /**
     * The session wants to run the shell line, as the test's listed parser reads it.
     *
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function shell(string $line, Closure $validation): self
    {
        return $this->steps([SessionHook::shell($line)], $validation);
    }

    /**
     * The session's context starts, and the reply to its hook is rendered and saved as the journal saves it.
     *
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function sessionStarted(Closure $validation): self
    {
        return $this->steps([SessionHook::sessionStarted()], $validation);
    }

    /**
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function contextCompacted(Closure $validation): self
    {
        return $this->steps([SessionHook::contextCompacted()], $validation);
    }

    /**
     * A prompt reaches the agent, and the reply to its hook is rendered and saved as the journal saves it.
     *
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function prompt(Closure $validation): self
    {
        return $this->steps([SessionHook::prompt()], $validation);
    }

    /**
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function toolFinished(string $command, Closure $validation): self
    {
        return $this->steps([SessionHook::toolFinished($command)], $validation);
    }

    /**
     * The session stops at the end of its first turn.
     *
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function stop(Closure $validation): self
    {
        return $this->steps([SessionHook::stop()], $validation);
    }

    /**
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function stopAfterRefusal(Closure $validation): self
    {
        return $this->steps([SessionHook::stopAfterRefusal()], $validation);
    }

    /**
     * The fact happens, sent through the dispatcher to its listeners as the journal sends it.
     *
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function event(Event $event, Closure $validation): self
    {
        return $this->steps([$event], $validation);
    }

    /**
     * One engine pass delivers a tick.
     *
     * @param  Closure(StateAssert): mixed  $validation
     */
    public function tick(Closure $validation): self
    {
        return $this->steps([new ScenarioTick()], $validation);
    }

    /**
     * The same state answers hooks for another driver from here on.
     */
    public function repliedFor(DriverCapability $driver): self
    {
        $this->driver = $driver;

        return $this;
    }

    /**
     * The answer of a hook; none for a fact or a tick, which leave no answer to read.
     */
    private function deliver(SessionHook|HookInput|Event|ScenarioTick $step): HookReply|null
    {
        if ($step instanceof SessionHook) {
            return $this->deliver($step->inputFor($this->stack->target));
        }

        if ($step instanceof HookInput) {
            return $this->requests->replyHook($this->stack->target, $step, $this->driver);
        }

        if ($step instanceof Event) {
            $this->app->make(StackTransaction::class)->run(
                fn () => $this->app->make(Dispatcher::class)->dispatch($step),
            );

            return null;
        }

        $this->app->make(EnginePass::class)->run(fn () => $this->app->make(TickDelivery::class)->deliver(hrtime(true)));

        return null;
    }
}
