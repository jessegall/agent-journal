<?php

declare(strict_types=1);

namespace Domain\Notifications\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Models\Notification;

/**
 * The one notification a user has of an agent that takes none of its news.
 */
final readonly class UntakenNewsNotices
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    /**
     * The occurrence of the notification about the agent's actor.
     */
    public function occurrenceOf(string $agentActorId): string
    {
        return "notifications.untaken-news.{$agentActorId}";
    }

    /**
     * Deletes the user's notification of the agent; nothing while there is none.
     */
    public function withdraw(string $ownerId, string $agentActorId): void
    {
        $occurrence = $this->occurrenceOf($agentActorId);

        foreach (Notification::query()->addressedTo($ownerId)->withOccurrence($occurrence)->option() as $told) {
            $command = new DeleteNotificationCommand($told->id);

            $this->current->actingAs($ownerId, fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
