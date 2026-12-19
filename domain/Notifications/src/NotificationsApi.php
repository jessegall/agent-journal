<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Resources\NotificationResource;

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

    // ----------[ Writes ]----------

    /**
     * Creates a notification for the actor and gives back its resource.
     */
    public function create(string $title, string $text, string $recipient): NotificationResource
    {
        $data = CreateNotificationData::of($title, $text, $recipient);

        return $this->commands->dispatch(new CreateNotificationCommand($data));
    }
}
