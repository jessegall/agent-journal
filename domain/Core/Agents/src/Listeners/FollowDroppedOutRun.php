<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Commands\NoteCameBack\NoteCameBackCommand;
use Domain\Core\Agents\Commands\NoteDropOut\NoteDropOutCommand;
use Domain\Core\Agents\Models\AgentRestart;
use Illuminate\Container\Attributes\Scoped;

/**
 * Notes each agent whose turn broke off, and each that came back with a turn that ended well.
 */
#[Scoped]
final readonly class FollowDroppedOutRun
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Only a run that ended and the stop that ends a turn count; a turn that ended well costs one look on an index.
     */
    public function handle(DriverRunEnded|HookCalled $event): void
    {
        if ($event instanceof DriverRunEnded && $event->droppedOut) {
            $this->commands->dispatch(new NoteDropOutCommand($event->actorId, $event->runId));

            return;
        }

        if ($event instanceof HookCalled && (! $event->isStop() || ! $event->changesTurn)) {
            return;
        }

        if (AgentRestart::query()->forActorId($event->actorId)->exists()) {
            $this->commands->dispatch(new NoteCameBackCommand($event->actorId));
        }
    }
}
