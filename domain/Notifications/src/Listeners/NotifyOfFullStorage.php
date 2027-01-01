<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Storage\Events\StorageStayedOverLimit;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies the owners that clearing was not enough.
 */
final readonly class NotifyOfFullStorage
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private JournalOwners $owners,
    ) {}

    public function handle(StorageStayedOverLimit $event): void
    {
        $title = __('notifications.storage.full_title');
        $text = __('notifications.storage.full');

        foreach ($this->owners->ids() as $ownerId) {
            $data = CreateNotificationData::new($title, $text, $ownerId, new Some($event->occurrence));
            $command = new CreateNotificationCommand($data);

            $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
