<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Notifications\Models\Notification;

/**
 * The request of a page about one notification.
 */
final class NotificationRequest extends RecordRequest
{
    /**
     * The notification the address names; not found when it does not exist.
     */
    public function record(): Notification
    {
        return Notification::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the notification's id.
     */
    protected function routeParameter(): string
    {
        return 'notification';
    }
}
