<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;

/**
 * All an agent reads of a run that worked in a place it cannot read.
 */
final class RestrictedRunData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
    ) {}
}
