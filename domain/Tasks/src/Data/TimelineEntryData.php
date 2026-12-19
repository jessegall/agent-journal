<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a log as a timeline shows it: when and by whom it was written, its text and whether it is important.
 */
#[TypeScript]
final class TimelineEntryData extends JournalData
{
    /**
     * @param  Option<string>  $time
     * @param  string  $writer
     * @param  string  $text
     * @param  bool  $isImportant
     */
    public function __construct(
        public readonly Option $time,
        public readonly string $writer,
        public readonly string $text,
        public readonly bool $isImportant,
    ) {}
}
