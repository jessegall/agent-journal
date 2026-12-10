<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Requests\Web\NotificationHistoryRequest;
use App\Notifications\Data\NotificationPage;
use Inertia\ScrollMetadata;

/**
 * A page of the bell's history that is already read, for the infinite scroll: its receipts in items, and the cursor
 * of the next older page.
 *
 * @implements ScrollPageResolver<NotificationPage>
 *
 * @deprecated
 */
final readonly class NotificationReceiptDataResolver implements ScrollPageResolver
{
    private function __construct(private NotificationPage $page, private string|null $cursor = null) {}

    /**
     * The page read at this cursor; the newest page has none.
     */
    public static function fromPage(NotificationPage $page, string|null $cursor = null): self
    {
        return new self($page, $cursor);
    }

    public function resolve(): NotificationPage
    {
        return $this->page;
    }

    public static function itemsField(): string
    {
        return 'items';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata(NotificationHistoryRequest::PAGE, null, $page->nextCursor, $this->cursor ?? 1);
    }
}
