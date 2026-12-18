<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CastClasses;

use App\Engine\Data\JournalData;

/**
 * The label of a shelf.
 */
final class ShelfLabel extends JournalData
{
    public function __construct(
        public readonly string $text,
    ) {}
}
