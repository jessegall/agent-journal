<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Storage\Events\DiskRanLow;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies the owners once that a disk has little room left.
 */
final readonly class NotifyOfLowDisk
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private JournalOwners $owners,
    ) {}

    public function handle(DiskRanLow $event): void
    {
        $title = __('notifications.storage.low_disk_title');

        $text = __('notifications.storage.low_disk', [
            'disk' => $event->name,
            'free' => round($event->freeBytes / 1073741824, 1),
        ]);

        foreach ($this->owners->ids() as $ownerId) {
            $data = CreateNotificationData::new($title, $text, $ownerId, new Some($event->occurrence));
            $command = new CreateNotificationCommand($data);

            $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
