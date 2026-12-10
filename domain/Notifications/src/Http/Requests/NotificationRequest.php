<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsStore;

/**
 * The request of a page about one notification.
 */
final class NotificationRequest extends RecordRequest
{
    protected const string PARAMETER = 'notification';

    /**
     * The notification the address names; not found when it does not exist.
     */
    public function notification(): Notification
    {
        return $this->store(NotificationsStore::class)->findOrFail($this->recordId());
    }
}
