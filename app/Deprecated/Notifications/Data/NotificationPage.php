<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Notifications\Data\NotificationItem;

/**
 * One page of the signed-in actor's notifications, newest first: the highest sequence in it, the scope's version and
 * exact unread count, and the cursor of the next older page when there is one.
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationPage extends Data
{
    public const int SIZE = 20;

    /**
     * @param  string|null  $changesCursor  Where catching up on later changes starts, at this snapshot's version; none
     *                                      while the actor has no scope.
     * @param  list<NotificationItem>  $items
     */
    public function __construct(
        public readonly string|null $through,
        public readonly string $version,
        public readonly int $unread,
        public readonly string|null $nextCursor,
        public readonly string|null $changesCursor,
        #[DataCollectionOf(NotificationItem::class)]
        public readonly array $items,
    ) {}

    /**
     * The page of an actor that has never received a notification: nothing read, nothing unread, nothing to catch up on.
     */
    public static function emptyScope(): self
    {
        return self::from([
            'through' => null,
            'version' => '0',
            'unread' => 0,
            'nextCursor' => null,
            'changesCursor' => null,
            'items' => [],
        ]);
    }
}
