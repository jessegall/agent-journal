<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ScrollReadStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class TerminalLinesPageData extends Data
{
    /**
     * @param  list<TerminalFragmentData>  $fragments
     * @param  list<StreamPositionData>  $starts
     * @param  list<StreamPositionData>  $ends
     */
    public function __construct(
        public readonly ScrollReadStatus $status,
        public readonly int $requestId,
        public readonly string $scope,
        #[Ulid]
        public readonly string|null $segmentId,
        #[DataCollectionOf(TerminalFragmentData::class)]
        public readonly array $fragments,
        #[DataCollectionOf(StreamPositionData::class)]
        public readonly array $starts,
        #[DataCollectionOf(StreamPositionData::class)]
        public readonly array $ends,
        public readonly string|null $older = null,
        public readonly string|null $later = null,
    ) {}
}
