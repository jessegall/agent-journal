<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;

/**
 * The last check result and whether a pass has cleared its failure.
 */
final class CheckStateData extends JournalData
{
    public function __construct(
        public readonly CheckResultData $result,
        public readonly string $at,
        public readonly bool $wasFailing,
    ) {}
}
