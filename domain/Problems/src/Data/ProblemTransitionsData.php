<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The changes after the browser's cursor, oldest first, with where to go on and whether older ones were pruned.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemTransitionsData extends Data
{
    /**
     * @param  list<ProblemTransitionData>  $entries
     */
    public function __construct(
        #[DataCollectionOf(ProblemTransitionData::class)]
        public readonly array $entries,
        public readonly int $nextSequence,
        public readonly bool $hasMore,
        public readonly bool $hasRetentionGap,
    ) {}
}
