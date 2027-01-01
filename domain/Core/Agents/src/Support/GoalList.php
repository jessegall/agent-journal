<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\CurrentWalk;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\GoalItemSource;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalStop;
use Domain\Core\Agents\States\GoalState;
use Override;

/**
 * Reads the goals of an agent from every kind of goal, whether or not the agent has a state for it.
 */
final readonly class GoalList implements Contracts\GoalList
{
    public function __construct(
        private Journal $journal,
        private KnownFrameReader $frames,
        private AgentHoldupReader $holdups,
        private CurrentWalk $walk,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function atStop(string $actorId): GoalStop
    {
        return $this->walk->remember("goals-at-stop:{$actorId}", fn (): GoalStop => $this->readStop($actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isReminded(string $actorId, GoalItem $goal): bool
    {
        foreach ($this->frames->statesLikeEach([$actorId], GoalState::class) as $states) {
            return array_any(
                $states,
                static fn (ActorState $state): bool => $state instanceof GoalState && $state->hasReminded($goal),
            );
        }

        return false;
    }

    /**
     * The goals of the agent with the one that leads: the first it can go on with of each kind, the most pressing of
     * those. Nothing leads while the agent waits.
     */
    private function readStop(string $actorId): GoalStop
    {
        if ($this->holdups->waitingAmong([$actorId]) !== []) {
            return new GoalStop(isQuiet: true);
        }

        $heldKeys = [];
        $lead = new None();
        $leading = new None();

        foreach ($this->journal->extensions()->implementing(GoalItemSource::class)->make() as $source) {
            $goals = GoalItem::needed(GoalSourceCall::answerOr(fn (): array => $source->items([$actorId]), []));
            $first = array_find($goals, static fn (GoalItem $goal): bool => $goal->isActive);

            array_push($heldKeys, ...array_map(self::keyOf(...), $goals));

            if ($first === null) {
                continue;
            }

            if ($lead->filter(static fn (GoalItem $other): bool => $other->comesBefore($first))->isEmpty()) {
                $lead = new Some($first);
                $leading = new Some($source::class);
            }
        }

        return new GoalStop($heldKeys, false, $lead, $leading);
    }

    /**
     * The key that names the goal in the reminders shown.
     */
    private static function keyOf(GoalItem $goal): string
    {
        return GoalState::keyOf($goal->record, $goal->isInTesting);
    }
}
