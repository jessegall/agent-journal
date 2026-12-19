<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Actors\Contracts;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Runs\ScriptTriggerRunner;
use Generator;

/**
 * Runs the scripts that wait for an agent's hook moments, apart from its stop: what they say is given with the answer,
 * and what they say when the session ends waits for the next turn.
 */
#[State(Contracts\Actor::class, 'scripts.hooks', uniqueBy: new Some([]))]
final class ScriptHooksState extends ActorState
{
    public function __construct(private readonly ScriptTriggerRunner $scripts) {}

    // ----------[ Hooks ]----------

    /**
     * Runs the scripts that wait for a session start.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        yield from $this->inReply(HookType::SessionStarted, $call);
    }

    /**
     * Runs the scripts that wait for a resumed session.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::SessionResumed)]
    public function onSessionResumed(HookCall $call): Generator
    {
        yield from $this->inReply(HookType::SessionResumed, $call);
    }

    /**
     * Runs the scripts that wait for a prompt.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->inReply(HookType::PromptSubmitted, $call);
    }

    /**
     * Runs the scripts that wait for a tool request.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        yield from $this->inReply(HookType::ToolRequested, $call);
    }

    /**
     * Runs the scripts that wait for a finished tool.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        yield from $this->inReply(HookType::ToolFinished, $call);
    }

    /**
     * Runs the scripts that wait for a native subagent of the program to start.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::SubagentStarted)]
    public function onSubagentStarted(HookCall $call): Generator
    {
        yield from $this->inReply(HookType::SubagentStarted, $call);
    }

    /**
     * Runs the scripts that wait for a native subagent of the program to stop.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::SubagentStopped)]
    public function onSubagentStopped(HookCall $call): Generator
    {
        yield from $this->inReply(HookType::SubagentStopped, $call);
    }

    /**
     * Runs the scripts that wait for the end of a session; what they say waits for the next turn.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::SessionEnded)]
    public function onSessionEnded(HookCall $call): Generator
    {
        $occurrenceKey = HookType::SessionEnded->value.':'.hash('sha256', serialize($call));
        $delivery = ScriptDeliveryData::forOccurrence($occurrenceKey);

        yield from $this->scripts->evaluate($this->actorId, HookType::SessionEnded, $call, $delivery);
    }

    // ----------[ Internals ]----------

    /**
     * Runs the scripts that wait for the hook moment, with what they say given in the answer.
     *
     * @param  HookType  $hookType
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    private function inReply(HookType $hookType, HookCall $call): Generator
    {
        yield from $this->scripts->evaluate($this->actorId, $hookType, $call, ScriptDeliveryData::inReply());
    }
}
