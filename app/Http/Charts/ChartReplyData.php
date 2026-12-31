<?php

declare(strict_types=1);

namespace App\Http\Charts;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The numbers of the chart lines a page asked for.
 */
#[TypeScript]
final class ChartReplyData extends JournalData
{
    /**
     * @param  list<ChartNumbersData>  $charts
     */
    public function __construct(
        #[DataCollectionOf(ChartNumbersData::class)]
        public readonly array $charts,
    ) {}
}
