<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Attributes\Rules\DistinctList;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a terminal's newer lines start: the segment of a run and, for each stream the terminal shows in their order, the
 * byte its next read starts at, the start of a line still without its newline or else the stream's end.
 */
#[TypeScript]
#[ValidationOnRead]
final class LaterOutputData extends Data
{
    /**
     * @param  list<StreamPositionData>  $starts
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        #[Ulid]
        public readonly string $segmentId,
        #[DataCollectionOf(StreamPositionData::class), Min(1), DistinctList('stream')]
        public readonly array $starts,
    ) {}
}
