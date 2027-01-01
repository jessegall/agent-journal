<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Contracts\SettledGoalSource;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;

/**
 * Has each kind of goal look after an agent whose turn is over, who waits for nothing and owes no answer.
 */
#[Connection('deferred')]
final readonly class SettleHeldGoals implements Job, ShouldQueue
{
    public function __construct(public string $actorId) {}

    /**
     * Asks each kind about what the agent left open, and offers it new work when none had any.
     */
    public function handle(
        Journal $journal,
        FreeAgentActorIds $free,
        RequiredGoals $required,
        CurrentActor $current,
    ): void {
        $filters = AgentFilters::forActors($this->actorId)->listed()->undismissed()->takingNewTasks();
        $found = $free->read($filters, Agent::query(), static fn (Agent $agent): Agent => $agent);

        if ($found === [] || $required->of($this->actorId) !== []) {
            return;
        }

        $hadWork = false;

        foreach ($journal->extensions()->implementing(SettledGoalSource::class)->make() as $source) {
            $settle = fn (): bool => $source->settle($this->actorId);
            $hadWork = $current->actingAs($this->actorId, $settle) || $hadWork;
        }

        if (! $hadWork) {
            HandOutNextGoal::dispatch($this->actorId);
        }
    }
}
