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
final class TerminalStatusData extends Data
{
    /** @param  list<StreamPositionData>  $ends */
    public function __construct(
        public readonly ScrollReadStatus $status,
        #[Ulid]
        public readonly string|null $segmentId,
        public readonly bool $isFinished,
        public readonly bool $isIncomplete,
        public readonly bool $isDrained,
        #[DataCollectionOf(StreamPositionData::class)]
        public readonly array $ends,
    ) {}
}
