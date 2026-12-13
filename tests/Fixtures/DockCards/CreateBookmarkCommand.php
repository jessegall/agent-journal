<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Bus\Command;

/**
 * Creates a bookmark.
 */
final readonly class CreateBookmarkCommand extends Command
{
    public function __construct(public CreateBookmarkData $data) {}
}
