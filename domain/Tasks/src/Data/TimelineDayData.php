<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The lines of a log written on one day, under the day's name, such as Today.
 */
#[TypeScript]
final class TimelineDayData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<TimelineEntryData>  $entries
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(TimelineEntryData::class)]
        public readonly array $entries,
    ) {}
}
