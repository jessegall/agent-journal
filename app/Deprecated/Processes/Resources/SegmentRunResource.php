<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Dtos\RunStatus;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Resources\Concerns\IncludesRunStatus;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Resources\EvidenceReadResource;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Resources\OutputAssessmentResource;
use App\Deprecated\Processes\Resources\OutputChunkResource;
use App\Deprecated\Processes\Resources\ReaderPositionResource;
use App\Deprecated\Processes\Resources\ResultReceiptResource;

/**
 * A segment run as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SegmentRunResource extends Resource
{
    use IncludesRecordMetadata;
    use IncludesRunStatus;

    /**
     * @param  array<string, int>  $streamOffsets
     * @param  Collection<int, OutputAssessmentResource>  $assessments
     * @param  Collection<int, OutputChunkResource>  $chunks
     * @param  Collection<int, EvidenceReadResource>  $evidenceReads
     * @param  RelatedResource<OutputAssessmentResource>  $latestAssessment
     * @param  RelatedResource<SegmentRunResource>  $parentSegmentRun
     * @param  Collection<int, ReaderPositionResource>  $positions
     * @param  Collection<int, ResultReceiptResource>  $resultReceipts
     * @param  RelatedResource<ProcessRunResource>  $run
     */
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
        public readonly array $streamOffsets,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(OutputAssessmentResource::class)]
        public readonly Collection $assessments = new Collection(),
        #[DataCollectionOf(OutputChunkResource::class)]
        public readonly Collection $chunks = new Collection(),
        #[DataCollectionOf(EvidenceReadResource::class)]
        public readonly Collection $evidenceReads = new Collection(),
        #[RelatedResourceOf(OutputAssessment::class)]
        public readonly RelatedResource $latestAssessment = new RelatedResource(),
        #[RelatedResourceOf(SegmentRun::class)]
        public readonly RelatedResource $parentSegmentRun = new RelatedResource(),
        #[DataCollectionOf(ReaderPositionResource::class)]
        public readonly Collection $positions = new Collection(),
        #[DataCollectionOf(ResultReceiptResource::class)]
        public readonly Collection $resultReceipts = new Collection(),
        #[RelatedResourceOf(ProcessRun::class)]
        public readonly RelatedResource $run = new RelatedResource(),
    ) {}
}
