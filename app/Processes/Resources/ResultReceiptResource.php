<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Dtos\ResultSource;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\ResultReceipt;
use App\Processes\Models\SegmentRun;
use App\Processes\Resources\Concerns\IncludesResultSource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Shell\Models\RuleRevision;
use App\Shell\Resources\RuleRevisionResource;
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
