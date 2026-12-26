<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use Generator;
use Override;

/**
 * Holds the lines states gave at tools whose response was sent before, until the agent gets them with its next tool or
 * prompt, or as it wants to stop.
 */
#[State(Actor::class, 'engine.tool_lines', uniqueBy: new Some([]))]
final class ToolLinesState extends ActorState implements ToolTextSource
{
    /**
     * The lines, by the id of the hook they came from.
     *
     * @var array<string, string>
     */
    public array $lines = [];

    /**
     * {@inheritDoc}
     *
     * @return Generator<int, ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): Generator
    {
        foreach ($this->lines as $hookId => $line) {
            yield ToolRuleData::text($hookId, $line);
        }
    }

    /**
     * {@inheritDoc}
     *
     * @return list<never>
     */
    #[Override]
    public function releaseTexts(array $keys): array
    {
        $this->lines = array_diff_key($this->lines, array_flip($keys));

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->lines = [...$this->lines, ...$incoming->lines];
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->lines === [];
    }

    /**
     * Keeps the agent at work until it has the lines of its last tool, and lets go of them only when that refusal is the
     * answer the agent is shown.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($call->canHoldStop && ! $this->isFinished()) {
            $reason = StateResponse::refuseStop(implode("\n\n", $this->lines));

            yield $reason;
            yield new OnDelivery(fn (): array => $this->releaseTexts(array_keys($this->lines)), new Some($reason));
        }
    }

    /**
     * Gives the lines with the prompt, when the turn ended before the agent used another tool.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        foreach ($this->lines as $line) {
            yield new ContextLine($line);
        }

        $this->lines = [];
    }
}
