<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

/**
 * A bookmark was created.
 */
final readonly class BookmarkCreated implements BookmarkEvent
{
    public function __construct(public string $bookmarkId) {}
}
