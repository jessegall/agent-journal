<?php

declare(strict_types=1);

namespace Domain\Questions\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Generator;
use Override;

/**
 * Keeps the lines on how questions of child agents ended until the agent's next tool or turn, and never starts it.
 */
#[State(AgentActorType::class, 'questions.news', uniqueBy: new Some([]))]
final class QuestionNewsState extends ActorState implements ToolTextSource
{
    /**
     * The line not shown yet of each question, by the question's id.
     *
     * @var array<string, string>
     */
    public array $lines = [];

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
     * Gives the lines with the agent's next tool.
     *
     * @param  ToolCaller  $caller
     * @return Generator<mixed, ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): Generator
    {
        foreach ($this->keyedLines() as $key => $line) {
            yield ToolRuleData::text($key, $line);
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
        $given = array_intersect_key($this->keyedLines(), array_flip($keys));

        $this->lines = array_diff($this->lines, $given);

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the lines with the prompt the agent is sent.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $fitting = $call->room->fitting($this->keyedLines());

        foreach ($fitting as $line) {
            yield new ContextLine($line);
        }

        yield new OnDelivery(fn (): array => $this->releaseTexts(array_keys($fitting)));
    }

    // ----------[ Internals ]----------

    /**
     * The lines, each by the name of its rule, which a newer line of the same question does not share.
     *
     * @return array<string, string>
     */
    private function keyedLines(): array
    {
        $keyed = [];

        foreach ($this->lines as $questionId => $line) {
            $keyed[$questionId.'@'.hash('crc32b', $line)] = $line;
        }

        return $keyed;
    }
}
