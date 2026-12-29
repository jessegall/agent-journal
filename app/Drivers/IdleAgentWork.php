<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnLock;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * Does something to what an agent left, only while that agent does not work.
 */
#[Scoped]
final readonly class IdleAgentWork
{
    public function __construct(private PresenceReader $presences, private TurnLock $lock) {}

    /**
     * Whether the agent is offline and has no run open.
     */
    public function isIdle(string $actorId): bool
    {
        return ! $this->presences->isOnline($actorId) && DriverRun::query()->openOfActor($actorId)->doesntExist();
    }

    /**
     * Does the work when the agent is still idle while its turn lock is held, so no new turn can start in between.
     *
     * @param  string  $actorId
     * @param  Closure(): void  $work
     * @return void
     */
    public function run(string $actorId, Closure $work): void
    {
        if (! $this->lock->hasTaken($actorId)) {
            return;
        }

        try {
            if ($this->isIdle($actorId)) {
                $work();
            }
        } finally {
            $this->lock->release($actorId);
        }
    }
}
