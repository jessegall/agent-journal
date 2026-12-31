<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Machine\MachineShares;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\FreeMemoryReader;
use Closure;
use Illuminate\Contracts\Queue;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs the turns of one agent one after another, while the turns of different agents run beside each other.
 */
final readonly class TurnQueue
{
    /**
     * The queue connection whose workers run turns, and what the turn of an agent alone waits for, without a time limit.
     */
    public const string CONNECTION = 'turns';

    public function __construct(
        private TurnLock $lock,
        private WaitingTurnLine $waiting,
        private CurrentActor $current,
        private Queue\Factory $queues,
        private Settings $settings,
        private HeldTurns $held,
        private FreeMemoryReader $memory,
    ) {}

    /**
     * Whether turns stand in line for a free place now, or for the memory of one more agent.
     */
    public function isLineBusy(): bool
    {
        return $this->queues->connection(self::CONNECTION)->pendingSize() > 0;
    }

    /**
     * Whether a turn of the agent queued now has to wait for a free place: it runs no other turn, and as many turns run
     * or stand ready as may run at once, or the machine has no memory for one more beside them.
     */
    public function waitsForPlace(string $actorId): bool
    {
        $queue = $this->queues->connection(self::CONNECTION);
        $running = $queue->reservedSize() + $queue->pendingSize();

        if ($running === 0 || $this->lock->isTaken($actorId)) {
            return false;
        }

        return $this->isFull($running) || ! $this->memory->hasCapacityForAgent($running - $this->held->count());
    }

    /**
     * Whether as many turns as may run at once are at work, without those that wait for their provider.
     */
    private function isFull(int $running): bool
    {
        $most = $this->settings->numberOf(MachineShares::AGENTS_AT_ONCE);

        return $most !== MachineShares::NO_LIMIT && $running - $this->held->count() >= $most;
    }

    /**
     * Runs the turn as the agent when it has no other running; else the job waits in the agent's line until it is free.
     *
     * @param  string  $actorId
     * @param  ShouldQueue  $job
     * @param  Closure(): void  $turn
     */
    public function run(string $actorId, ShouldQueue $job, Closure $turn): void
    {
        if (! $this->lock->hasTaken($actorId)) {
            $this->waiting->add($actorId, $job);

            // The turn before it may have ended in between, and then nothing else lets this one go.
            if (! $this->lock->isTaken($actorId)) {
                $this->waiting->moveFirst($actorId);
            }

            return;
        }

        try {
            $this->current->actingAs($actorId, $turn);
        } finally {
            $this->lock->release($actorId);

            $this->waiting->moveFirst($actorId);
        }
    }
}
