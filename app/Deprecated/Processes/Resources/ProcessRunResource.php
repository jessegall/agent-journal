<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Dtos\RunStatus;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Enums\RunOrigin;
use App\Deprecated\Processes\Enums\RunRequestIntent;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Models\RunOutcome;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Resources\Concerns\IncludesRunStatus;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Enums\WaitPolicy;
use App\Deprecated\Shell\Resources\EvidencePermitResource;
use App\Deprecated\Shell\Resources\EvidenceReadResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Resources\ProcessEventResource;
use App\Deprecated\Processes\Resources\RunOutcomeResource;
use App\Deprecated\Processes\Resources\ProcessOutputResource;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Processes\Resources\ResultReceiptResource;
use App\Deprecated\Processes\Resources\RunResultConflictResource;

/**
 * A process run as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProcessRunResource extends Resource
{
    use IncludesRecordMetadata;
    use IncludesRunStatus;

    /**
     * @param  RelatedResource<RunOutcomeResource>  $attemptOutcome
     * @param  Collection<int, ProcessEventResource>  $events
     * @param  Collection<int, EvidencePermitResource>  $evidencePermits
     * @param  Collection<int, EvidenceReadResource>  $evidenceReads
     * @param  RelatedResource<SegmentRunResource>  $newestSegment
     * @param  Collection<int, RunOutcomeResource>  $outcomes
     * @param  Collection<int, ProcessOutputResource>  $processOutputs
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, SegmentRunResource>  $recentlyWrittenSegments
     * @param  Collection<int, ResultReceiptResource>  $resultReceipts
     * @param  Collection<int, RunResultConflictResource>  $runResultConflicts
     * @param  Collection<int, SegmentRunResource>  $segments
     */
    public function __construct(
        #[Hidden]
        public readonly RunStatus $runStatus,
        public readonly RunMode $mode,
        public readonly RunOrigin $origin,
        public readonly CarbonImmutable|null $watchedAcceptedAt,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
        public readonly ShellDialect $dialect,
        public readonly string $registryRevision,
        public readonly string $policyRevision,
        public readonly string|null $stopReason,
        public readonly string $staleReason,
        public readonly int $updateSequence,
        public readonly string $workingFolder,
        public readonly WaitPolicy $waitPolicy,
        public readonly int|null $waitVetoNode,
        public readonly string $waitVetoReason,
        public readonly int $foregroundSeconds,
        public readonly CarbonImmutable|null $readerDeadlineAt,
        public readonly CarbonImmutable|null $consumedAt,
        public readonly CarbonImmutable|null $heartbeatAt,
        public readonly CarbonImmutable|null $shownAt,
        public readonly CarbonImmutable|null $stopRequestedAt,
        public readonly RunRequestIntent $requestIntent,
        public readonly string|null $responsibleType,
        #[Ulid]
        public readonly string|null $responsibleId,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(RunOutcome::class)]
        public readonly RelatedResource $attemptOutcome = new RelatedResource(),
        #[DataCollectionOf(ProcessEventResource::class)]
        public readonly Collection $events = new Collection(),
        #[DataCollectionOf(EvidencePermitResource::class)]
        public readonly Collection $evidencePermits = new Collection(),
        #[DataCollectionOf(EvidenceReadResource::class)]
        public readonly Collection $evidenceReads = new Collection(),
        #[RelatedResourceOf(SegmentRun::class)]
        public readonly RelatedResource $newestSegment = new RelatedResource(),
        #[DataCollectionOf(RunOutcomeResource::class)]
        public readonly Collection $outcomes = new Collection(),
        #[DataCollectionOf(ProcessOutputResource::class)]
        public readonly Collection $processOutputs = new Collection(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(SegmentRunResource::class)]
        public readonly Collection $recentlyWrittenSegments = new Collection(),
        #[DataCollectionOf(ResultReceiptResource::class)]
        public readonly Collection $resultReceipts = new Collection(),
        #[DataCollectionOf(RunResultConflictResource::class)]
        public readonly Collection $runResultConflicts = new Collection(),
        #[DataCollectionOf(SegmentRunResource::class)]
        public readonly Collection $segments = new Collection(),
    ) {}
}
