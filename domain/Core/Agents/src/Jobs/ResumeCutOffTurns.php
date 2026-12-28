<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\TurnLock;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Delay;

/**
 * Has every agent whose turn was cut off go on, one after another. It starts a moment into the minute, so it finds the
 * turns the clean-up of that minute ended.
 */
#[RunEvery(1), Delay(15)]
final class ResumeCutOffTurns implements BusMessage, ShouldQueue
{
    /**
     * The seconds between the starts of two agents, as each may start a container.
     */
    private const int SECONDS_BETWEEN = 5;

    /**
     * How many agents start at most, which fits in the minute before the next look.
     */
    private const int MOST_AGENTS = 12;

    /**
     * Puts the turn of each agent that works on nothing else in line, the one cut off first at the front. One that stands
     * there already keeps its place.
     */
    public function handle(TurnLock $lock, Dispatcher $jobs, DriverRunStore $runs): void
    {
        // Looked at one by one, so it stops once enough free agents are found. Those past the limit come at a later look.
        $runIds = $runs->findMany(DriverRunFilters::toGoOn()->limit(QueryLimit::MOST_RECORDS))
            ->lazy()
            ->reject(static fn (DriverRunContract $run): bool => $lock->isTaken($run->actorId))
            ->take(self::MOST_AGENTS)
            ->keys()
            ->all();

        foreach ($runIds as $place => $runId) {
            $resume = new ResumeCutOffTurn($runId);

            $jobs->dispatch($resume->delay($place * self::SECONDS_BETWEEN));
        }
    }
}
