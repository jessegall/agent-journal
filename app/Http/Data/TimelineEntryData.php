<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $time,
        public readonly string $writer,
        public readonly string $text,
        public readonly bool $isImportant,
    ) {}
}
