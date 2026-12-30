<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands around the lines of the System log section: its filters and search, and the labels of its columns.
 */
#[TypeScript]
final class SystemLogData extends JournalData
{
    /**
     * @param  ListFiltersData  $filters
     * @param  string  $severityLabel
     * @param  string  $messageLabel
     * @param  string  $timesLabel
     * @param  string  $timeLabel
     * @param  string  $emptyText
     */
    public function __construct(
        public readonly ListFiltersData $filters,
        public readonly string $severityLabel,
        public readonly string $messageLabel,
        public readonly string $timesLabel,
        public readonly string $timeLabel,
        public readonly string $emptyText,
    ) {}
}
