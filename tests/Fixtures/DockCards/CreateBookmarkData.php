<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Data\JournalData;

/**
 * The title of a new bookmark.
 */
final class CreateBookmarkData extends JournalData
{
    public function __construct(public readonly string $title) {}
}
