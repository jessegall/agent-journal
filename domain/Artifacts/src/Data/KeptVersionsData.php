<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * How many of the newest versions of an artifact stay, one at least.
 */
final class KeptVersionsData extends JournalData
{
    public function __construct(public readonly int $count) {}
}
