<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Sessions\TurnDispatcher;
use App\Engine\Sessions\TurnQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\RedisQueue;
use Illuminate\Queue\WorkerOptions;
use Tests\Support\LinesUpTurns;

/**
 * Loses the worker of a turn on the line of turns, and runs what the line then holds as Laravel's worker does.
 */
trait LosesWorkers
{
    use LinesUpTurns;

    /**
     * How many jobs one run of the line takes at most.
     */
    private const int MOST_JOBS = 10;

    /**
     * How long a start that waits puts its next try off.
     */
    private const int SECONDS_PUT_OFF = 5;

    /**
     * Puts the job in line, has a worker claim it and die before it does anything, and gives the line once the dispatcher
     * put the job back.
     */
    private function lineAfterLostWorker(ShouldQueue $job): RedisQueue
    {
        $line = $this->redisTurns();

        $line->push($job);
        $line->pop();

        $this->travel(1)->minutes();

        $this->app->make(TurnDispatcher::class)->releaseClaimedTurns();

        return $line;
    }

    /**
     * Runs the jobs of the line, also those they put there themselves and those put off for a moment, then empties it.
     */
    private function runLine(RedisQueue $line): void
    {
        $name = config('queue.connections.turns.queue');
        $worker = $this->app->make('queue.worker');

        for ($left = self::MOST_JOBS; $left > 0 && $line->pendingSize() + $line->delayedSize() > 0; $left--) {
            if ($line->pendingSize() === 0) {
                $this->travel(self::SECONDS_PUT_OFF)->seconds();
            }

            $worker->runNextJob(TurnQueue::CONNECTION, $name, new WorkerOptions(sleep: 0));
        }

        $line->clear(null);
    }
}
