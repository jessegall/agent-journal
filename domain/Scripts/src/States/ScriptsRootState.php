<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Enums\HookType;
use Domain\Core\Actors\Models\Actor;
use Domain\Scripts\Language\EventObject;
use Domain\Scripts\Language\HookObject;
use Domain\Scripts\Language\ScriptParser;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Models\Script;

/**
 * The root state of every agent: it runs every saved script's handlers for the agent's hooks and the journal's
 * events.
 */
#[RootState(Actor::class)]
#[StateType('scripts.root')]
final class ScriptsRootState extends ActorState implements AnyEventReceiver
{
    public function __construct(private readonly ScriptRunner $runner) {}

    // ----------[ Hooks ]----------

    /**
     * Runs the scripts that handle the hook when a session starts.
     *
     * @return iterable<mixed>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): iterable
    {
        return $this->runHook(HookType::SessionStarted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a prompt is submitted.
     *
     * @return iterable<mixed>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): iterable
    {
        return $this->runHook(HookType::PromptSubmitted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool is requested.
     *
     * @return iterable<mixed>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        return $this->runHook(HookType::ToolRequested, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool finishes.
     *
     * @return iterable<mixed>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        return $this->runHook(HookType::ToolFinished, $call);
    }

    /**
     * Runs the scripts that handle the hook when a stop is requested.
     *
     * @return iterable<mixed>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        return $this->runHook(HookType::StopRequested, $call);
    }

    /**
     * Runs the scripts that handle the hook when a session ends.
     *
     * @return iterable<mixed>
     */
    #[Hook(HookType::SessionEnded)]
    public function onSessionEnded(HookCall $call): iterable
    {
        return $this->runHook(HookType::SessionEnded, $call);
    }

    // ----------[ Events ]----------

    /**
     * Runs the scripts that handle the event.
     *
     * @return iterable<mixed>
     */
    public function onEvent(BusMessage $event): iterable
    {
        return $this->runScripts($event::class, ['event' => EventObject::of($event)]);
    }

    // ----------[ Internals ]----------

    /**
     * Runs the scripts for the hook moment and for any hook.
     *
     * @return iterable<mixed>
     */
    private function runHook(HookType $hookType, HookCall $call): iterable
    {
        $objects = ['hook' => HookObject::of($call)];

        yield from $this->runScripts($hookType->name, $objects);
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
        foreach (Script::query()->newestFirst()->get()->values()->all() as $script) {
            $parsed = ScriptParser::parse($script->source);

            yield from $this->runner->run($parsed, $trigger, $objects, $this->actorId);
        }
    }
}
