<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Resources\NotificationResource;
use PhpOption\Option;

/**
 * The reads and writes of the Notifications domain.
 */
final readonly class NotificationsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The notification with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<Notification>
     */
    public function find(string $id): Option
    {
        return Notification::findById($id);
    }

    /**
     * Returns the notification with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Notification
    {
        return Notification::query()->findOrFail($id);
    }

    // ----------[ Writes ]----------

    /**
     * Creates a notification for the actor and gives back its resource.
     */
    public function create(CreateNotificationData $data): NotificationResource
    {
        return $this->commands->dispatch(new CreateNotificationCommand($data));
    }

    /**
     * Updates the notification and gives back its resource.
     */
    public function update(string $notificationId, UpdateNotificationData $data): NotificationResource
    {
        return $this->commands->dispatch(new UpdateNotificationCommand($notificationId, $data));
    }

    /**
     * Deletes the notification.
     */
    public function delete(string $notificationId): void
    {
        $this->commands->dispatch(new DeleteNotificationCommand($notificationId));
    }

    /**
     * The CreateNotificationCommand for a caller to yield in its own batch.
     *
     * @param  CreateNotificationData  $data
     * @return CreateNotificationCommand
     */
    public function createNotificationCommand(CreateNotificationData $data): CreateNotificationCommand
    {
        return new CreateNotificationCommand($data);
    }
}
