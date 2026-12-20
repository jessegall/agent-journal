<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The System log section: its newest lines, its filters and search, and the labels of its columns.
 */
#[TypeScript]
final class SystemLogData extends JournalData
{
    /**
     * @param  list<SystemLogItemData>  $items
     * @param  ListFiltersData  $filters
     * @param  string  $severityLabel
     * @param  string  $messageLabel
     * @param  string  $timesLabel
     * @param  string  $timeLabel
     * @param  string  $emptyText
     */
    public function __construct(
        #[DataCollectionOf(SystemLogItemData::class)]
        public readonly array $items,
        public readonly ListFiltersData $filters,
        public readonly string $severityLabel,
        public readonly string $messageLabel,
        public readonly string $timesLabel,
        public readonly string $timeLabel,
        public readonly string $emptyText,
    ) {}
}
