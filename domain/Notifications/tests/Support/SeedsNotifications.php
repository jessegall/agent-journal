<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Support;

use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Resources\NotificationResource;

/**
 * Creates the notifications the tests of this domain start from.
 */
trait SeedsNotifications
{
    /**
     * An unread notification for the actor.
     */
    protected function notificationFor(string $recipientId): NotificationResource
    {
        $data = CreateNotificationData::new('Task 12 is done', 'The worker finished it.', $recipientId);

        return $this->dispatch(new CreateNotificationCommand($data));
    }
}
