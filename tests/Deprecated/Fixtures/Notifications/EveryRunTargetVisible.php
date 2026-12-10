<?php

declare(strict_types=1);

namespace Tests\Fixtures\Notifications;

use App\Deprecated\Notifications\Contracts\NotificationTargetQuery;
use App\Deprecated\Notifications\Dtos\NotificationLink;
use App\Deprecated\Support\IdList;

/**
 * A run target query that lets the reader see every run, so a test of the feed reads receipts without making runs.
 */
final readonly class EveryRunTargetVisible implements NotificationTargetQuery
{
    /**
     * @param  string|list<string>  ...$targetIds
     * @return array<int|string, NotificationLink>
     */
    public function linksFor(array|string ...$targetIds): array
    {
        $ids = IdList::flatten($targetIds);
        $links = array_map(self::linkOf(...), $ids);

        return array_combine($ids, $links);
    }

    public function disclosesMissing(): bool
    {
        return false;
    }

    private static function linkOf(string $id): NotificationLink
    {
        return new NotificationLink("Run {$id}", "/runs/{$id}");
    }
}
