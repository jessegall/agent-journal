<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use Domain\Core\Agents\Contracts\SettledGoalSource;
use Domain\Core\Agents\Events\GoalDecided;
use Domain\Core\Agents\Jobs\TakeBackUnbegunGoal;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Looks again after a while at a goal an agent with nothing to do was given.
 */
final readonly class WatchGrantedGoal
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Only a kind that takes work back is watched.
     */
    public function handle(GoalDecided $event): void
    {
        foreach ($event->granted as $offer) {
            if (is_a($offer->source, SettledGoalSource::class, allow_string: true)) {
                $this->jobs->dispatch(new TakeBackUnbegunGoal($offer));
            }
        }
    }
}
