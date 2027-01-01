<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\DeferredDisplays;
use App\Engine\Sessions\Commands\HandleHookEvents\HandleHookEventsCommand;
use App\Engine\Sessions\Hours\HandledHookTimer;
use App\Engine\Shell\Exceptions\HookProgramAway;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Log\Context\Repository;
use Throwable;

/**
 * Handles the hooks of one actor that wait, and shows once how its chat stands then.
 */
final readonly class HookEventRunner
{
    /**
     * Where the context keeps whose hooks this process handles.
     */
    private const string HANDLED_ACTOR_ID = 'handled_hooks_actor_id';

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private DeferredDisplays $displays,
        private HookEventLog $events,
        private HookEventLock $lock,
        private ExceptionHandler $failures,
        private HandledHookTimer $timer,
        private Repository $context,
    ) {}

    /**
     * Handles the hooks of the actor's first run that waits in one go, as that actor in that run, for a caller that holds
     * its lock, and returns how many there were. A failure is reported and counted for the first of them.
     */
    public function run(string $actorId): int
    {
        $this->displays->gatherFromNow();

        try {
            return $this->context->scope(
                fn (): int => $this->handleAs($actorId),
                hidden: [self::HANDLED_ACTOR_ID => $actorId],
            );
        } catch (HookProgramAway $away) {
            // No hook is at fault: each of them is handled once the program is back.
            throw $away;
        } catch (Throwable $failure) {
            $this->failures->report($failure);

            $this->events->countFailure($actorId);

            return 1;
        }
    }

    /**
     * Handles the hooks as the actor they came from.
     */
    private function handleAs(string $actorId): int
    {
        return $this->current->actingAs($actorId, fn (): int => $this->handle($actorId));
    }

    /**
     * Handles the hooks of the actor, and then what only shows them: the cards and marks, and the times of the hour.
     */
    private function handle(string $actorId): int
    {
        try {
            $handled = $this->commands->dispatch(new HandleHookEventsCommand($actorId));

            $this->displays->runHeld();
        } finally {
            // What was saved before a failure still has to reach the pages.
            $this->displays->runLast();
        }

        $this->timer->save();

        return $handled;
    }

    /**
     * Handles the hooks of the actor that wait, for a request that comes after them. While they are being handled it
     * does nothing, and never waits.
     */
    public function handleWaiting(string $actorId): void
    {
        // Nearly every request finds nothing that waits, so that is looked at before the actor is taken.
        // The lock lets its own holder in again, so hooks this process handles already are looked at first.
        if ($this->isHandling($actorId) || ! $this->events->isWaitingFor($actorId) || ! $this->lock->hasTaken($actorId)) {
            return;
        }

        try {
            $this->run($actorId);
        } finally {
            $this->lock->release($actorId);
        }
    }

    /**
     * Whether this process is handling the hooks of the actor now.
     */
    public function isHandling(string $actorId): bool
    {
        return $this->context->getHidden(self::HANDLED_ACTOR_ID) === $actorId;
    }
}
