<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\DeferredDisplays;
use App\Engine\Sessions\Commands\HandleHookEvents\HandleHookEventsCommand;
use App\Engine\Sessions\Hours\HandledHookTimer;
use App\Engine\Settings\Settings;
use App\Engine\States\ToolCardReader;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

/**
 * Handles the hooks of one actor that wait, and shows once how its chat stands then.
 */
final readonly class HookEventRunner
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private DeferredDisplays $displays,
        private HookEventLog $events,
        private HookEventLock $lock,
        private ExceptionHandler $failures,
        private Settings $settings,
        private HandledHookTimer $timer,
    ) {}

    /**
     * Handles the hooks of the actor in one go as that actor, for a caller that holds its lock, and returns how many
     * there were. A failure is reported and counted for the first of them.
     */
    public function run(string $actorId): int
    {
        $this->displays->gatherFromNow();

        try {
            return $this->current->actingAs($actorId, fn (): int => $this->handle($actorId));
        } catch (Throwable $failure) {
            $this->failures->report($failure);

            $this->events->countFailure($actorId);

            return 1;
        }
    }

    /**
     * Handles the hooks of the actor, and then what only shows them: the cards and marks, and the times of the hour.
     */
    private function handle(string $actorId): int
    {
        $handled = $this->commands->dispatch(new HandleHookEventsCommand($actorId));

        $this->displays->runHeld();

        $this->timer->save();

        return $handled;
    }

    /**
     * Returns once no hook of the actor waits any more and each is recorded, for a request that builds on them; at once
     * while no hook ever waits.
     */
    public function finishAll(string $actorId): void
    {
        if (! $this->settings->switchOf(ToolCardReader::SETTING)) {
            return;
        }

        $this->lock->acquire($actorId);

        try {
            while ($this->events->isWaitingFor($actorId)) {
                $this->run($actorId);
            }
        } finally {
            $this->lock->release($actorId);
        }
    }
}
