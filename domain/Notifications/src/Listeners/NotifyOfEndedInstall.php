<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Events\ExtensionInstallEnded;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies the user who approved an install that it is done or failed.
 */
final readonly class NotifyOfEndedInstall
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    public function handle(ExtensionInstallEnded $ended): void
    {
        $values = ['name' => $ended->name];

        $title = $ended->isInstalled
            ? __('notifications.extension.installed_title', $values)
            : __('notifications.extension.failed_title', $values);

        $text = $ended->isInstalled
            ? __('notifications.extension.installed')
            : __('notifications.extension.failed');

        $data = CreateNotificationData::new($title, $text, $ended->approvedByActorId);
        $command = new CreateNotificationCommand($data);

        $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
    }
}
