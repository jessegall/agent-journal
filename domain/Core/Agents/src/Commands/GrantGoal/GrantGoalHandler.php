<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\GrantGoal;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\GoalAvailability;

#[Handles(GrantGoalCommand::class)]
final readonly class GrantGoalHandler extends CommandHandler
{
    public function __construct(
        private GoalAvailability $availability,
        private Journal $journal,
        private CurrentActor $current,
    ) {}

    /**
     * Writes the agent's row first, so of two grants for one agent only one commits, then looks again and grants.
     */
    public function handle(GrantGoalCommand $command): bool
    {
        $actorId = $command->offer->actorId;

        $eligible = Agent::query()->forActorId($actorId)->listed()->undismissed()->takingNewTasks();

        if (! $command->offer->isAssigned) {
            $eligible->withoutWork();
        }

        foreach ($eligible->option() as $agent) {
            $agent->beginGrant();

            $candidate = $agent->goalCandidate();

            return $this->availability->mayTake($candidate, $command->isWithinTurn)
                && $this->availability->mayBeGiven($command->offer, $candidate)
                && $this->isGrantedBySource($command->offer);
        }

        return false;
    }

    /**
     * Whether the source of the offer gave the agent the work.
     */
    private function isGrantedBySource(GoalOffer $offer): bool
    {
        $sources = $this->journal->extensions()->implementing(GoalSource::class)->make();

        return array_any(
            $sources,
            fn (GoalSource $source): bool => $source::class === $offer->source
                && $this->current->actingAs($offer->actorId, $source->grant($offer, ...)),
        );
    }
}
