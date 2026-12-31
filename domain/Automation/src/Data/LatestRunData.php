<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * The latest run of an automation as an agent reads it.
 */
final class LatestRunData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $cause
     * @param  string  $status
     * @param  string  $scheduledAt
     * @param  Option<string>  $reason
     * @param  Option<string>  $receipt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $cause,
        public readonly string $status,
        public readonly string $scheduledAt,
        public readonly Option $reason,
        public readonly Option $receipt,
    ) {}
}
