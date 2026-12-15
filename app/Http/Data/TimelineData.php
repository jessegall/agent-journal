<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A log grouped by day, newest first, with its title, the words of its Important mark and filter, and what it says
 * while it is empty.
 */
#[TypeScript]
final class TimelineData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<TimelineDayData>  $days
     * @param  string  $importantLabel
     * @param  string  $importantOnlyLabel
     * @param  string  $emptyText
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(TimelineDayData::class)]
        public readonly array $days,
        public readonly string $importantLabel,
        public readonly string $importantOnlyLabel,
        public readonly string $emptyText,
    ) {}
}
