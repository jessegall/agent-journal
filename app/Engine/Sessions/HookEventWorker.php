<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Shell\Exceptions\HookProgramAway;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Facade;

/**
 * Handles the hooks that wait, those of one actor in one go. Several workers run side by side, and an actor belongs to
 * one of them until its hooks are handled and recorded.
 */
final readonly class HookEventWorker
{
    public function __construct(
        private Application $app,
        private HookEventLog $events,
        private HookEventLock $lock,
        private HookEventSignal $signal,
        private ExceptionHandler $failures,
    ) {}

    /**
     * Handles the hooks of the first actor no other worker has, and returns how many there were.
     */
    public function handleNext(): int
    {
        foreach ($this->events->waitingActorIds() as $actorId) {
            $handled = $this->handleAlone($actorId);

            if ($handled > 0) {
                return $handled;
            }
        }

        return 0;
    }

    /**
     * Sleeps until a hook is reported, or for a second.
     */
    public function sleep(): void
    {
        $this->signal->wait();
    }

    /**
     * Handles the hooks of the actor while no other worker can; none when another has the actor.
     */
    private function handleAlone(string $actorId): int
    {
        if (! $this->lock->hasTaken($actorId)) {
            return 0;
        }

        $this->lock->commitAtOnce();

        try {
            return $this->handle($actorId);
        } finally {
            $this->lock->release($actorId);
        }
    }

    /**
     * Handles the hooks of the actor in a scope of its own. The facades go too: a job that is queued takes who acts from
     * one, which would hold on to the scope of the first actor.
     */
    private function handle(string $actorId): int
    {
        $this->app->forgetScopedInstances();

        Facade::clearResolvedInstances();

        try {
            return $this->app->make(HookEventRunner::class)->run($actorId);
        } catch (HookProgramAway $away) {
            $this->failures->report($away);

            return 0;
        }
    }
}
