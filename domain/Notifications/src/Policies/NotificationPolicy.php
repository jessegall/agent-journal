<?php

declare(strict_types=1);

namespace Domain\Notifications\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Notifications\Models\Notification;

/**
 * A notification is for its recipient alone.
 */
final class NotificationPolicy
{
    /**
     * Whether the actor may open the notification.
     */
    public function view(Actor $actor, Notification $notification): bool
    {
        return $notification->recipient === $actor->actorId();
    }

    /**
     * Whether the actor may change the notification.
     */
    public function update(Actor $actor, Notification $notification): bool
    {
        return $this->view($actor, $notification);
    }

    /**
     * Whether the actor may delete the notification.
     */
    public function delete(Actor $actor, Notification $notification): bool
    {
        return $this->view($actor, $notification);
    }
}
