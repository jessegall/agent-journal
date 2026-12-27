<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Data\JournalResource;

/**
 * A bookmark as it is sent out.
 */
final class BookmarkResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly int $number,
    ) {}
}
