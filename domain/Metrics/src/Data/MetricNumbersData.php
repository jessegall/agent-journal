<?php

declare(strict_types=1);

namespace Domain\Metrics\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the numbers of a metric, newest first.
 */
#[TypeScript]
final class MetricNumbersData extends JournalData
{
    /**
     * @param  list<MetricNumberData>  $rows
     * @param  int  $total  how many numbers the metric has
     * @param  int  $page  from one
     * @param  int  $pages
     */
    public function __construct(
        #[DataCollectionOf(MetricNumberData::class)]
        public readonly array $rows,
        public readonly int $total,
        public readonly int $page,
        public readonly int $pages,
    ) {}
}
