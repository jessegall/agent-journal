<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Resources\Concerns\IncludesRunStatus;
use App\Processes\Data\RunStatus;
use App\Processes\Enums\SegmentEndType;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A segment run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SegmentRunResource extends Resource
{
    use IncludesRunStatus;
    use IncludesRecordMetadata;

    public function __construct(
        #[Hidden]
        public readonly RunStatus $runStatus,
        #[Ulid]
        public readonly string $processRunId,
        public readonly int $syntaxNode,
        public readonly int $attempt,
        public readonly string $operation,
        public readonly int|null $pid,
        public readonly string|null $host,
        public readonly SegmentEndType $endType,
        public readonly int $endCode,
        public readonly string|null $endReason,
        public readonly bool $streamsDrained,
        public readonly string $skipReason,
        public readonly string $stopReason,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
