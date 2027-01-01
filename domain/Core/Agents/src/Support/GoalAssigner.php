<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\CurrentWalk;
use Domain\Core\Agents\Commands\GrantGoal\GrantGoalCommand;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Exceptions\RefusedGoalOffer;
use Domain\Core\Agents\Jobs\HandOutNextGoal;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * Picks the best goal of all kinds for an agent and grants it.
 */
final readonly class GoalAssigner implements Contracts\GoalAssigner
{
    public function __construct(
        private Journal $journal,
        private CommandBus $commands,
        private Dispatcher $jobs,
        private GoalAvailability $availability,
        private CurrentActor $current,
        private CurrentWalk $walk,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function grantInTurn(string $actorId): Generator
    {
        foreach ($this->offersFor($actorId) as $offer) {
            $isGranted = yield new GrantGoalCommand($offer, isWithinTurn: true);

            if ($isGranted) {
                return new Some($offer);
            }
        }

        return new None();
    }

    /**
     * Grants an agent with nothing to do its best goal. When another took it meanwhile it chooses once more, and leaves
     * a second such loss to one later try.
     *
     * @param  string  $actorId
     * @param  bool  $isLastTry
     * @return Option<GoalOffer>
     */
    public function grantWhenIdle(string $actorId, bool $isLastTry): Option
    {
        $offers = $this->walk->alone($this->offersFor($actorId, ...));

        foreach (array_slice($offers, 0, 1) as $first) {
            if ($this->isGranted($first)) {
                return new Some($first);
            }

            return $this->grantAnotherThan($first, $isLastTry);
        }

        return new None();
    }

    /**
     * Grants the best goal of the agent now, unless it is the one it just could not have.
     *
     * @param  GoalOffer  $lost
     * @param  bool  $isLastTry
     * @return Option<GoalOffer>
     */
    private function grantAnotherThan(GoalOffer $lost, bool $isLastTry): Option
    {
        if (! $this->availability->isFreeWithPlace($lost->actorId)) {
            return new None();
        }

        $offers = $this->walk->alone($this->offersFor($lost->actorId, ...));
        $others = collect($offers)->reject($lost->isSameAs(...));

        foreach ($others->take(1) as $offer) {
            if ($this->isGranted($offer)) {
                return new Some($offer);
            }

            if (! $isLastTry) {
                $this->jobs->dispatch(new HandOutNextGoal($offer->actorId, isLastTry: true));
            }
        }

        return new None();
    }

    /**
     * The best offer of every kind that has one, the first to be done first.
     *
     * @param  string  $actorId
     * @return list<GoalOffer>
     */
    private function offersFor(string $actorId): array
    {
        $offers = [];

        foreach ($this->journal->extensions()->implementing(GoalSource::class)->make() as $source) {
            foreach ($this->offerOf($source, $actorId) as $offer) {
                $offers[] = $offer;
            }
        }

        return GoalOffer::inOrder($offers);
    }

    /**
     * What the source offers the agent; none when it has nothing, or offers what it may not, which is reported.
     *
     * @param  GoalSource  $source
     * @param  string  $actorId
     * @return Option<GoalOffer>
     */
    private function offerOf(GoalSource $source, string $actorId): Option
    {
        $asked = $this->current->actingAs($actorId, $source->bestFor($actorId, ...), ...);

        foreach (GoalSourceCall::answerOr($asked, new None()) as $offer) {
            if ($offer->isProperFor($source, $actorId)) {
                return new Some($offer);
            }

            report(RefusedGoalOffer::of($source, $offer));
        }

        return new None();
    }

    /**
     * Whether the offer was granted to the agent that has nothing to do.
     */
    private function isGranted(GoalOffer $offer): bool
    {
        $command = new GrantGoalCommand($offer, isWithinTurn: false);

        return GoalSourceCall::answerOr($this->commands->dispatch($command, ...), false);
    }
}
