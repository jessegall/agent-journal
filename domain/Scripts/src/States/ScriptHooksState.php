<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Actors\Contracts;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Runs\ScriptTriggerRunner;
use Generator;
use Override;

/**
 * Runs the scripts that wait for an agent's hook moments, apart from its stop: what they say is given with the answer,
 * and what they say when the session ends waits for the next turn.
 */
#[StaleAfter(ScriptEvent::class)]
#[State(Contracts\Actor::class, 'scripts.hooks', uniqueBy: new Some([]))]
final class ScriptHooksState extends ActorState implements ToolRuleSource
{
    public function __construct(private readonly ScriptTriggerRunner $scripts) {}

    /**
     * Has the states see every tool while a saved script waits for one.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if (! $this->scripts->isWaitedFor(HookType::ToolRequested)) {
            return [];
        }

        return [ToolRuleData::leaveToStates(ToolConditionData::everyTool())];
    }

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
        yield from $this->afterStart(HookType::SessionStarted, $call);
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
        yield from $this->afterStart(HookType::SessionResumed, $call);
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
     * Runs the scripts that wait for a native subagent of the driver to start.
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
     * Runs the scripts that wait for a native subagent of the driver to stop.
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
        $delivery = ScriptDeliveryData::ofOccurrence(HookType::SessionEnded->value, $call);

        yield from $this->scripts->evaluate($this->actorId, HookType::SessionEnded, $call, $delivery);
    }

    // ----------[ Internals ]----------

    /**
     * Runs the scripts that wait for a start of a session. An agent reads nothing at a start but the line that sends it
     * to its overview, so what a script writes to it comes with its first tool.
     *
     * @param  HookType  $hookType
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    private function afterStart(HookType $hookType, HookCall $call): Generator
    {
        $delivery = ScriptDeliveryData::ofOccurrence($hookType->value, $call);

        yield from $this->scripts->evaluate($this->actorId, $hookType, $call, $delivery);
    }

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
