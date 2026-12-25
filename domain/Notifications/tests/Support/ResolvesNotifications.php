<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Support;

use App\Engine\Bus;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Notifications\Events\NotificationCreated;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Resources\NotificationResource;
use Illuminate\Support\Facades\Event;

/**
 * Reads the notifications created while a test runs, through the created events and the Notifications API.
 */
trait ResolvesNotifications
{
    /**
     * Records the notifications created from now on, and the other events given, and lets every other event through.
     *
     * @param  list<class-string>  $alsoRecorded
     */
    protected function recordNotifications(array $alsoRecorded = []): void
    {
        Event::fake([NotificationCreated::class, ...$alsoRecorded]);

        // The bus took the event dispatcher when it was made; the next command is sent by a bus that records.
        $this->app->forgetInstance(CommandBus::class);
        $this->app->forgetInstance(Bus\CommandBus::class);
        $this->forgetApis();
    }

    /**
     * The notifications created since they were recorded.
     *
     * @return list<NotificationResource>
     */
    protected function notificationsCreated(): array
    {
        $notifications = [];

        foreach (Event::dispatched(NotificationCreated::class) as $arguments) {
            $notifications[] = Notification::query()->findOrFail($arguments[0]->notificationId)->asResource();
        }

        return $notifications;
    }

    /**
     * The texts of the notifications created for the recipient since they were recorded.
     *
     * @param  string  $recipientId
     * @return list<string>
     */
    protected function notificationTextsFor(string $recipientId): array
    {
        $received = array_filter(
            $this->notificationsCreated(),
            static fn (NotificationResource $notification): bool => $notification->recipient === $recipientId,
        );

        return array_values(
            array_map(static fn (NotificationResource $notification): string => $notification->text, $received),
        );
    }
}
