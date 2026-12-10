<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Shell\Data\SegmentSummaryData;

/**
 * A line's classification as plain data: whether every segment is known, the classes the line needs and each segment.
 *
 * @deprecated
 */
#[TypeScript]
final class ClassificationSummaryData extends Data
{
    /**
     * @param  list<string>  $classes
     * @param  list<SegmentSummaryData>  $segments
     */
    public function __construct(
        public readonly bool $isKnown,
        public readonly array $classes,
        #[DataCollectionOf(SegmentSummaryData::class)]
        public readonly array $segments,
    ) {}
}
