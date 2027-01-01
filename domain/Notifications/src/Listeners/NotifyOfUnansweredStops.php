<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Core\Agents\Events\UnansweredStopsPassed;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies a user whose message an agent ended its turn without answering.
 */
final readonly class NotifyOfUnansweredStops
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private UserReader $users,
        private ActorNameReader $names,
    ) {}

    public function handle(UnansweredStopsPassed $passed): void
    {
        if ($this->users->among([$passed->recipientId]) === []) {
            return;
        }

        $name = $this->names->nameOf($passed->actorId);

        $values = [
            'name' => $name,
            'chat' => $passed->chat,
        ];

        $data = CreateNotificationData::new(
            __('notifications.unanswered_stops.title', ['name' => $name]),
            __("notifications.unanswered_stops.{$passed->action->value}", $values),
            $passed->recipientId,
            new Some($passed->occurrence),
        );

        $command = new CreateNotificationCommand($data);

        $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
    }
}
