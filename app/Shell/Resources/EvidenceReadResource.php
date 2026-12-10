<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\Resources\ProcessRunResource;
use App\Processes\Resources\SegmentRunResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Shell\Enums\EvidenceSource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An evidence read as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class EvidenceReadResource extends Resource
{
    /**
     * @param  RelatedResource<ProcessRunResource>  $processRun
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<SegmentRunResource>  $segmentRun
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $processRunId,
        #[Ulid]
        public readonly string $segmentRunId,
        public readonly EvidenceSource $source,
        public readonly int $firstByte,
        public readonly int $endByte,
        public readonly CarbonImmutable $readAt,
        #[RelatedResourceOf(ProcessRun::class)]
        public readonly RelatedResource $processRun = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(SegmentRun::class)]
        public readonly RelatedResource $segmentRun = new RelatedResource(),
    ) {}
}
