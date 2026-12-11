<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Enums\HookMoment;
use Domain\Actors\Models\Actor;
use Domain\Scripts\Language\EventObject;
use Domain\Scripts\Language\HookObject;
use Domain\Scripts\Language\ScriptParser;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\ScriptsStore;

/**
 * The root state of every agent: it runs every saved script's handlers for the agent's hooks and the journal's
 * events.
 */
#[RootState(Actor::class)]
#[StateType('scripts.root')]
final class ScriptsRootState extends ActorState implements AnyEventReceiver
{
    public function __construct(private readonly ScriptsStore $scripts, private readonly ScriptRunner $runner) {}

    // ----------[ Hooks ]----------

    /**
     * Runs the scripts that handle the hook when a session starts.
     */
    public function onSessionStarted(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::SessionStarted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a prompt is submitted.
     */
    public function onPromptSubmitted(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::PromptSubmitted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool is requested.
     */
    public function onToolRequested(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::ToolRequested, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool finishes.
     */
    public function onToolFinished(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::ToolFinished, $call);
    }

    /**
     * Runs the scripts that handle the hook when a stop is requested.
     */
    public function onStopRequested(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::StopRequested, $call);
    }

    /**
     * Runs the scripts that handle the hook when a session ends.
     */
    public function onSessionEnded(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::SessionEnded, $call);
    }

    // ----------[ Events ]----------

    /**
     * Runs the scripts that handle the event.
     *
     * @return iterable<mixed>
     */
    public function onEvent(BusMessage $event): iterable
    {
        $objects = ['event' => EventObject::of($event)];

        return $this->runScripts($event::class, $objects);
    }

    // ----------[ Internals ]----------

    /**
     * Runs the scripts for the hook moment and for any hook.
     *
     * @return iterable<mixed>
     */
    private function runHook(HookMoment $moment, HookCall $call): iterable
    {
        $objects = ['hook' => HookObject::of($call)];

        yield from $this->runScripts($moment->name, $objects);
        yield from $this->runScripts(ScriptParser::ANY_HOOK, $objects);
    }

    /**
     * Runs every saved script for the trigger with the objects.
     *
     * @param  array<string, mixed>  $objects
     * @return iterable<mixed>
     */
    private function runScripts(string $trigger, array $objects): iterable
    {
        foreach ($this->scripts->scripts() as $script) {
            $parsed = ScriptParser::parse($script->source);

            yield from $this->runner->run($parsed, $trigger, $objects, $this->actorId);
        }
    }
}
