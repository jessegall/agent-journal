<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Resources\ProcessRunResource;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Shell\Enums\EvidenceSource;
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
