<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * The version a change of an artifact is made on, and what changed.
 */
final class NextVersionData extends JournalData
{
    public function __construct(
        public readonly int $basedOn,
        public readonly string $change,
    ) {}
}
