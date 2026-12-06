<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Enums\ScrollReadStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class TerminalStatusData extends Data
{
    /** @param  list<StreamPositionData>  $ends */
    public function __construct(
        public readonly ScrollReadStatus $status,
        public readonly string|null $segmentId,
        public readonly bool $finished,
        public readonly bool $incomplete,
        public readonly bool $drained,
        #[DataCollectionOf(StreamPositionData::class)]
        public readonly array $ends,
    ) {}
}
