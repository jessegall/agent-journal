<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;

/**
 * An open line: its number, the digest of its code and when it ends.
 */
final class ServiceLineData extends JournalData
{
    public function __construct(
        public readonly string $meeting,
        public readonly string $code,
        public readonly int $until,
    ) {}
}
