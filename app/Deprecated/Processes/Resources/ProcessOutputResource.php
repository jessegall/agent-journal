<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process output as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProcessOutputResource extends Resource
{
    /**
     * @param  RelatedResource<ProcessRunResource>  $processRun
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        #[Ulid]
        public readonly string|null $projectId,
        #[Ulid]
        public readonly string $processRunId,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
        public readonly int|null $waitedSeconds,
        public readonly CarbonImmutable $movedAt,
        public readonly CarbonImmutable|null $movedOnAt = null,
        #[RelatedResourceOf(ProcessRun::class)]
        public readonly RelatedResource $processRun = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
