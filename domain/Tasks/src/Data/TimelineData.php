<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Tasks\Data\Builders\TimelineDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A log grouped by day, newest first, with its title, the words of its Important mark and filter, and what it says
 * while it is empty.
 */
#[Buildable]
#[TypeScript]
final class TimelineData extends JournalData
{
    use TimelineDataBuilder;

    /**
     * @param  string  $title
     * @param  list<TimelineEntryData>  $entries
     * @param  int  $count  how many lines the whole log has
     * @param  bool  $hasImportant  whether any line of the log is important
     * @param  bool  $isImportantOnly  whether only the important lines show
     * @param  Option<int>  $nextLineCount  how many lines to show with older ones; none once all lines show
     * @param  string  $moreLabel  the button that shows older lines
     * @param  string  $importantLabel
     * @param  string  $importantOnlyLabel
     * @param  string  $emptyText
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(TimelineEntryData::class)]
        public readonly array $entries,
        public readonly int $count,
        public readonly bool $hasImportant,
        public readonly bool $isImportantOnly,
        public readonly Option $nextLineCount,
        public readonly string $moreLabel,
        public readonly string $importantLabel,
        public readonly string $importantOnlyLabel,
        public readonly string $emptyText,
    ) {}
}
