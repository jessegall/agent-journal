<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Resources\NotificationResource;
use Spatie\LaravelData\Optional;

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
     * @return Option<NotificationResource>
     */
    public function find(string $id): Option
    {
        return Notification::findById($id)->map(
            static fn (Notification $notification): NotificationResource => $notification->asResource(),
        );
    }

    /**
     * Returns the notification with the id, and fails when there is none.
     */
    public function findOrFail(string $id): NotificationResource
    {
        return Notification::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a notification for the actor and gives back its resource.
     */
    public function create(string $title, string $text, string $recipient): NotificationResource
    {
        $data = CreateNotificationData::of($title, $text, $recipient);

        return $this->commands->dispatch(new CreateNotificationCommand($data));
    }

    /**
     * Updates the notification and gives back its resource.
     */
    public function update(
        string $notificationId,
        string|Optional $title = new Optional(),
        string|Optional $text = new Optional(),
        string|Optional $recipient = new Optional(),
        NotificationStatus|Optional $status = new Optional(),
    ): NotificationResource {
        $data = UpdateNotificationData::from(
            [
                'title' => $title,
                'text' => $text,
                'recipient' => $recipient,
                'status' => $status,
            ],
        );

        $updated = $this->commands->dispatch(new UpdateNotificationCommand([$notificationId], $data));

        return $updated[0];
    }

    /**
     * Deletes the notification.
     */
    public function delete(string $notificationId): void
    {
        $this->commands->dispatch(new DeleteNotificationCommand($notificationId));
    }
}
