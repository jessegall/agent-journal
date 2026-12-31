<?php

declare(strict_types=1);

namespace App\Http\Charts;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one chart line reads now: the table to draw, since when it holds, and what changes it.
 */
#[TypeScript]
final class ChartNumbersData extends JournalData
{
    /**
     * @param  string  $source  the line as it was asked
     * @param  ChartStatus  $status
     * @param  Option<string>  $table  the rows of a Markdown table
     * @param  Option<string>  $since  the moment the latest of the numbers was written or corrected
     * @param  bool  $isPartial  whether older numbers of the period were deleted
     * @param  list<string>  $events  the broadcasts after which the line reads differently
     * @param  Option<string>  $href  the page of what the line reads
     */
    public function __construct(
        public readonly string $source,
        public readonly ChartStatus $status,
        public readonly Option $table = new None(),
        public readonly Option $since = new None(),
        public readonly bool $isPartial = false,
        public readonly array $events = [],
        public readonly Option $href = new None(),
    ) {}
}
