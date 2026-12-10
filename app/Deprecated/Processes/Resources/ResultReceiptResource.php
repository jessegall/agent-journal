<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Dtos\ResultSource;
use App\Deprecated\Processes\Enums\ResultOutcome;
use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Resources\Concerns\IncludesResultSource;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Shell\Models\RuleRevision;
use App\Deprecated\Shell\Resources\RuleRevisionResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A result receipt as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ResultReceiptResource extends Resource
{
    use IncludesResultSource;

    /**
     * @param  RelatedResource<OutputAssessmentResource>  $outputAssessment
     * @param  RelatedResource<ProcessRunResource>  $processRun
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<ReaderRevisionResource>  $readerRevision
     * @param  RelatedResource<RuleRevisionResource>  $ruleRevision
     * @param  RelatedResource<SegmentRunResource>  $segmentRun
     * @param  RelatedResource<ResultReceiptResource>  $supersededBy
     */
    public function __construct(
        #[Hidden]
        public readonly ResultSource $resultSource,
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        #[Ulid]
        public readonly string $processRunId,
        public readonly int $attempt,
        public readonly string $workFingerprint,
        #[Ulid]
        public readonly string $outputAssessmentId,
        public readonly ResultOutcome $outcome,
        public readonly CarbonImmutable $publishedAt,
        #[RelatedResourceOf(OutputAssessment::class)]
        public readonly RelatedResource $outputAssessment = new RelatedResource(),
        #[RelatedResourceOf(ProcessRun::class)]
        public readonly RelatedResource $processRun = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(ReaderRevision::class)]
        public readonly RelatedResource $readerRevision = new RelatedResource(),
        #[RelatedResourceOf(RuleRevision::class)]
        public readonly RelatedResource $ruleRevision = new RelatedResource(),
        #[RelatedResourceOf(SegmentRun::class)]
        public readonly RelatedResource $segmentRun = new RelatedResource(),
        #[RelatedResourceOf(ResultReceipt::class)]
        public readonly RelatedResource $supersededBy = new RelatedResource(),
    ) {}
}
