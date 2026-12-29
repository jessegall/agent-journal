<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The install of a version: under way with its steps and Stop, or failed with why and what is back.
 */
#[TypeScript]
final class ExtensionRunData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $line
     * @param  bool  $isFailed
     * @param  float  $progress  from 0 to 1
     * @param  list<ExtensionStepData>  $steps
     * @param  Option<string>  $footText
     * @param  Option<PageActionData>  $stop
     * @param  Option<PageActionData>  $retry
     * @param  Option<string>  $report  plain text from outside, to copy and send
     * @param  string  $closeLabel
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        public readonly bool $isFailed,
        public readonly float $progress,
        #[DataCollectionOf(ExtensionStepData::class)]
        public readonly array $steps,
        public readonly Option $footText,
        public readonly Option $stop,
        public readonly Option $retry,
        public readonly Option $report,
        public readonly string $closeLabel,
    ) {}
}
