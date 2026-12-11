<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Notifications\Models\Notification;
use PhpOption\Some;

/**
 * Finds the notification records whose title holds the words.
 */
final readonly class NotificationSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $notificationRecords = Notification::query()->containingWords($words)->limit($limit)->get();

        return array_values($notificationRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a notification.
     */
    private static function hitOf(Notification $notification): SearchHit
    {
        $address = route('notifications.show', $notification->id);
        $record = RecordReference::of($notification);
        $statusLine = Some::create($notification->status->value);

        return new SearchHit(
            $record,
            "#{$notification->number} {$notification->title}",
            $statusLine,
            $address,
        );
    }
}
