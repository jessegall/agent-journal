<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\CurrentActor;
use Closure;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs the turns of one agent one after another, while the turns of different agents run beside each other.
 */
final readonly class TurnQueue
{
    /**
     * The queue connection whose workers run turns and nothing else, without a time limit.
     */
    public const string CONNECTION = 'turns';

    /**
     * The retry seconds.
     */
    private const int RETRY_SECONDS = 2;

    public function __construct(private TurnLock $lock, private Factory $queues, private CurrentActor $current) {}

    /**
     * Runs the turn as the agent when it has no other running; else queues the job again for a moment later.
     *
     * @param  string  $actorId
     * @param  ShouldQueue  $job
     * @param  Closure(): void  $turn
     */
    public function run(string $actorId, ShouldQueue $job, Closure $turn): void
    {
        if (! $this->lock->hasTaken($actorId)) {
            $this->queues->connection(self::CONNECTION)->later(self::RETRY_SECONDS, $job);

            return;
        }

        try {
            $this->current->actingAs($actorId, $turn);
        } finally {
            $this->lock->release($actorId);
        }
    }
}
