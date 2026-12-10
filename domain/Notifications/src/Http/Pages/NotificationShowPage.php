<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Pages;

use Domain\Notifications\Http\Layouts\NotificationsPageLayout;
use Illuminate\Http\Request;

/**
 * One notification beside the list. Opening it changes nothing.
 */
final class NotificationShowPage extends NotificationsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->notificationId($request);
    }

    protected function props(Request $request): array
    {
        $notification = $this->notifications->findOrFail($this->notificationId($request));

        return ['target' => $notification->asResource()];
    }

    /**
     * The id of the notification in the address.
     */
    private function notificationId(Request $request): string
    {
        return (string) $request->route('notification');
    }
}
