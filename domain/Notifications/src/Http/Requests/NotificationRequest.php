<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Notifications\Models\Notification;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one notification.
 */
#[Scoped]
final class NotificationRequest extends RecordRequest
{
    /**
     * The notification, read once for the request.
     */
    private Notification $notification;

    /**
     * The notification the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Notification
    {
        return $this->notification ??= Notification::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the notification's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'notification';
    }
}
