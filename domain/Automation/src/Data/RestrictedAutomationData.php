<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;

/**
 * All an agent reads of an automation that names a place it cannot read.
 */
final class RestrictedAutomationData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly int $version,
        public readonly string $status,
    ) {}
}
