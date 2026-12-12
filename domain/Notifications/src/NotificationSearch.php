<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * Finds the notification records whose title holds the words.
 */
final readonly class NotificationSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        $notificationRecords = Notification::query()->containingWords($words)->limit($limit)->get();

        return $notificationRecords->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a notification.
     */
    private static function hitOf(Notification $notification): SearchHit
    {
        return SearchHit::of($notification, 'notifications.show', "#{$notification->number} {$notification->title}")->withLine($notification->status->value);
    }
}
