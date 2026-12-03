<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Problems\Resources\ProblemTransitionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The changes after the browser's cursor, oldest first, with where to go on and whether older ones were pruned.
 */
#[TypeScript]
final class ProblemTransitionsData extends Data
{
    public function __construct(
        public readonly string $readKey,
        /**
         * @var list<ProblemTransitionData>
         */
        #[DataCollectionOf(ProblemTransitionData::class)]
        public readonly array $entries,
        public readonly int $nextSequence,
        public readonly bool $hasMore,
        public readonly bool $hasRetentionGap,
    ) {}
}
