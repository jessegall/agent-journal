<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use App\Http\Data\ListPageItemData;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Resources\NotificationResource;
use PhpOption\Option;

/**
 * The reads and writes of the Notifications domain.
 */
final readonly class NotificationsStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The notification with the id, if there is one.
     *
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
        return Notification::query()->withId($id)->firstOrFail();
    }

    /**
     * Every notification, newest number first, for a list page to page.
     *
     * @return ListQuery<Notification>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Notification::query()->newestNumberFirst());
    }

    /**
     * The actor's newest notifications as list items, at most this many.
     *
     * @return list<ListPageItemData>
     */
    public function newestItemsFor(Actor $actor, int $most): array
    {
        $newest = Notification::query()->addressedTo($actor->getKey())->newestNumberFirst()->limit($most)->get();

        return array_values($newest->map->toListItem()->all());
    }

    /**
     * How many notifications for the actor are still unread.
     */
    public function unreadCountFor(Actor $actor): int
    {
        return Notification::query()->unreadFor($actor->getKey())->count();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a notification for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateNotificationData $data): NotificationResource
    {
        return $this->commands->dispatch(new CreateNotificationCommand($actor->getKey(), $data));
    }

    /**
     * Updates the notification and gives back its resource.
     */
    public function update(Actor $actor, string $notificationId, UpdateNotificationData $data): NotificationResource
    {
        return $this->commands->dispatch(new UpdateNotificationCommand(
            $actor->getKey(),
            $notificationId,
            $data,
        ));
    }

    /**
     * Deletes the notification.
     */
    public function delete(Actor $actor, string $notificationId): void
    {
        $this->commands->dispatch(new DeleteNotificationCommand($actor->getKey(), $notificationId));
    }

    /**
     * Marks every unread notification of the actor read, and gives back how many it marked.
     */
    public function readAllFor(Actor $actor): int
    {
        $unreadIds = Notification::query()->unreadFor($actor->getKey())->pluck('id')->all();
        $read = new UpdateNotificationData(status: NotificationStatus::Read);

        foreach ($unreadIds as $notificationId) {
            $this->update($actor, $notificationId, $read);
        }

        return count($unreadIds);
    }
}
