<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\GoalItemSource;
use Domain\Core\Agents\States\GoalState;

/**
 * What an agent that wants to stop is to go on with: the one goal that leads, and the goals it has.
 */
final class GoalStop extends JournalDto
{
    /**
     * @param  list<string>  $heldKeys  the reminder keys of the goals the agent has
     * @param  bool  $isQuiet  whether the agent waits, so nothing is to be said
     * @param  Option<GoalItem>  $lead
     * @param  Option<class-string<GoalItemSource>>  $source  the kind whose goal leads
     */
    public function __construct(
        public readonly array $heldKeys = [],
        public readonly bool $isQuiet = false,
        public readonly Option $lead = new None(),
        public readonly Option $source = new None(),
    ) {}

    /**
     * The same with the suggested goal of a kind as the lead, when nothing leads and the agent does not wait.
     *
     * @param  class-string<GoalItemSource>  $source
     * @param  Option<GoalItem>  $suggestion
     * @return self
     */
    public function suggesting(string $source, Option $suggestion = new None()): self
    {
        if ($this->isQuiet || $this->lead->isDefined() || $suggestion->isEmpty()) {
            return $this;
        }

        return new self($this->heldKeys, false, $suggestion, new Some($source));
    }

    /**
     * Whether the goal that leads is of the kind.
     *
     * @param  class-string<GoalItemSource>  $source
     * @return bool
     */
    public function isLedBy(string $source): bool
    {
        return $this->source->select($source)->isDefined();
    }

    /**
     * The one direction: what to do about the lead, and how many other goals there are.
     */
    public function instructionFor(GoalItem $lead): string
    {
        $others = count(array_diff($this->heldKeys, [GoalState::keyOf($lead->record, $lead->isInTesting)]));

        if ($others === 0) {
            return $lead->instruction();
        }

        return implode(' ', [$lead->instruction(), trans_choice('agents.prompts.other_goals', $others)]);
    }

    /**
     * Every goal a reminder about the lead has named or left open.
     *
     * @param  GoalItem  $lead
     * @return list<string>
     */
    public function keysWith(GoalItem $lead): array
    {
        return array_values(array_unique([...$this->heldKeys, GoalState::keyOf($lead->record, $lead->isInTesting)]));
    }
}
