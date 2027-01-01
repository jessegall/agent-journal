<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\Events\GoalDecided;
use Domain\Core\Agents\Support\GoalAssigner;
use Domain\Core\Agents\Support\GoalAvailability;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Gives one agent that is free its next goal, while fewer agents work than may work at once.
 */
final class HandOutNextGoal implements Job, ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $actorId
     * @param  bool  $isLastTry  whether another loss of what it chose is left alone
     */
    public function __construct(public readonly string $actorId, public readonly bool $isLastTry = false) {}

    /**
     * Grants the goal and says what was decided, also when there was none for the agent.
     */
    public function handle(GoalAvailability $availability, GoalAssigner $assigner, Dispatcher $events): void
    {
        if (! $availability->isFreeWithPlace($this->actorId)) {
            return;
        }

        $granted = $assigner->grantWhenIdle($this->actorId, $this->isLastTry);

        $events->dispatch(new GoalDecided($this->actorId, $granted));
    }
}
