<?php

declare(strict_types=1);

namespace Domain\Metrics\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One number of a metric as its page shows it.
 */
#[TypeScript]
final class MetricNumberData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $value  as it reads, with commas
     * @param  int  $version
     * @param  string  $at  when it was seen
     * @param  string  $labels
     * @param  string  $by  who entered it
     * @param  list<MetricChangeData>  $changes  what it read before, the latest first
     * @param  string  $correctHref
     * @param  PageActionData  $delete
     */
    public function __construct(
        public readonly string $id,
        public readonly string $value,
        public readonly int $version,
        public readonly string $at,
        public readonly string $labels,
        public readonly string $by,
        #[DataCollectionOf(MetricChangeData::class)]
        public readonly array $changes,
        public readonly string $correctHref,
        public readonly PageActionData $delete,
    ) {}
}
