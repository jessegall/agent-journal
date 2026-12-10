<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\Enums\HookMoment;
use Domain\Actors\Models\Actor;
use Domain\Scripts\Language\EventObject;
use Domain\Scripts\Language\HookObject;
use Domain\Scripts\Language\ScriptParser;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\ScriptsDomain;

/**
 * The Scripts root on every agent's stack: it runs every saved script's handlers for the agent's hooks and for the
 * journal's events.
 */
#[RootState(Actor::class)]
#[StateType('scripts.root')]
final class ScriptsRootState extends ActorState
{
    public function __construct(private readonly ScriptsDomain $scripts, private readonly ScriptRunner $runner) {}

    // ----------[ Hooks ]----------

    public function onSessionStarted(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::SessionStarted, $call);
    }

    public function onPromptSubmitted(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::PromptSubmitted, $call);
    }

    public function onToolRequested(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::ToolRequested, $call);
    }

    public function onToolFinished(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::ToolFinished, $call);
    }

    public function onStopRequested(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::StopRequested, $call);
    }

    public function onSessionEnded(HookCall $call): iterable
    {
        return $this->runHook(HookMoment::SessionEnded, $call);
    }

    // ----------[ Events ]----------

    /**
     * @return iterable<mixed>
     */
    public function onEvent(BusMessage $event): iterable
    {
        $objects = ['event' => EventObject::of($event)];

        return $this->runScripts($event::class, $objects);
    }

    // ----------[ Internals ]----------

    /**
     * @return iterable<mixed>
     */
    private function runHook(HookMoment $moment, HookCall $call): iterable
    {
        $objects = ['hook' => HookObject::of($call)];

        yield from $this->runScripts($moment->name, $objects);
        yield from $this->runScripts(ScriptParser::ANY_HOOK, $objects);
    }

    /**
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
