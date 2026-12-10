<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Dtos\ResultSource;
use App\Processes\Enums\InterpretationStatus;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ReaderRevision;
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
 * An output assessment as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class OutputAssessmentResource extends Resource
{
    use IncludesResultSource;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<ReaderRevisionResource>  $readerRevision
     * @param  RelatedResource<OutputAssessmentResource>  $replacesAssessment
     * @param  RelatedResource<RuleRevisionResource>  $ruleRevision
     * @param  RelatedResource<SegmentRunResource>  $segmentRun
     */
    public function __construct(
        #[Hidden]
        public readonly ResultSource $resultSource,
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly InterpretationStatus $interpretation,
        public readonly ResultOutcome $outcome,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(ReaderRevision::class)]
        public readonly RelatedResource $readerRevision = new RelatedResource(),
        #[RelatedResourceOf(OutputAssessment::class)]
        public readonly RelatedResource $replacesAssessment = new RelatedResource(),
        #[RelatedResourceOf(RuleRevision::class)]
        public readonly RelatedResource $ruleRevision = new RelatedResource(),
        #[RelatedResourceOf(SegmentRun::class)]
        public readonly RelatedResource $segmentRun = new RelatedResource(),
    ) {}
}
