<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Attributes\Rules\DistinctList;
use App\Processes\Enums\OutputStream;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the earlier lines of a terminal continue: the segment of a run, the streams still to read in the order the
 * terminal shows them, and the byte of the last of them that the lines shown so far start at.
 */
#[TypeScript]
#[ValidationOnRead]
final class EarlierOutputData extends Data
{
    /**
     * @param  list<OutputStream>  $streams
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        #[Ulid]
        public readonly string $segmentId,
        #[Min(1), DistinctList]
        public readonly array $streams,
        #[Min(0)]
        public readonly int $before,
    ) {}
}
