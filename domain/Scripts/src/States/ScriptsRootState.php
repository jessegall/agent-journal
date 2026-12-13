<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Enums\HookType;
use Domain\Core\Actors\Models\Actor;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ParsedScript;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Models\Script;
use Override;

/**
 * The root state of every agent: it runs every saved script's handlers for the agent's hooks and the journal's
 * events.
 */
#[State(Actor::class, 'scripts.root', isRoot: true)]
final class ScriptsRootState extends ActorState implements AnyEventReceiver
{
    public function __construct(private readonly ScriptRunner $runner, private readonly ActorResolver $actors) {}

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
    #[Override]
    public function onEvent(BusMessage $event): iterable
    {
        return $this->runScripts($event::class, $event);
    }

    // ----------[ Internals ]----------

    /**
     * Runs the scripts that wait for the type of hook.
     *
     * @return iterable<mixed>
     */
    private function runHook(HookType $hookType, HookCall $call): iterable
    {
        return $this->runScripts($hookType, $call);
    }

    /**
     * Runs every saved script that waits for the source, with the values its trigger gives this actor; a script that
     * does not wait for it reads nothing.
     *
     * @return iterable<mixed>
     */
    private function runScripts(string|HookType $source, object $occurrence): iterable
    {
        foreach (Script::query()->newestFirst()->get()->values()->all() as $script) {
            $parsed = ScriptParser::parse($script->source);

            foreach ($parsed->triggerOf($source) as $trigger) {
                yield from $this->runWithValues($parsed, $trigger, $occurrence);
            }
        }
    }

    /**
     * Runs the script's handlers of the trigger when it gives this actor values.
     *
     * @return iterable<mixed>
     */
    private function runWithValues(ParsedScript $parsed, RegisteredTrigger $trigger, object $occurrence): iterable
    {
        $actor = $this->actors->actorOf($this->actorId);

        foreach ($trigger->trigger->valuesFor($occurrence, $actor) as $values) {
            yield from $this->runner->run($parsed, $trigger->trigger->source(), [$trigger->valuesName() => $values]);
        }
    }
}
