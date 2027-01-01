<?php

declare(strict_types=1);

namespace App\Engine\Records\Data;

use App\Engine\Data\JournalData;

/**
 * How the link of a record stands after it was asked to end.
 */
final class SharedLinkEndData extends JournalData
{
    public function __construct(
        public readonly bool $isEnded,
        public readonly int $generation,
    ) {}
}
