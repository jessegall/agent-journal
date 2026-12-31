<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * How the command of a check ended last, with what it printed.
 */
final class CheckOutcomeData extends JournalData
{
    /**
     * @param  string  $at
     * @param  string  $status
     * @param  Option<int>  $exitCode
     * @param  string  $reason
     * @param  string  $output
     */
    public function __construct(
        public readonly string $at,
        public readonly string $status,
        public readonly Option $exitCode,
        public readonly string $reason,
        public readonly string $output,
    ) {}
}
