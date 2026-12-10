<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Resources\ProcessRunResource;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Models\ShellRequest;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An evidence permit as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class EvidencePermitResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<ProcessRunResource>  $processRun
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<ShellRequestResource>  $shellRequest
     */
    public function __construct(
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $workingFolder,
        public readonly string $sourceLine,
        public readonly string $runnerType,
        #[Ulid]
        public readonly string $runnerId,
        public readonly int $byteCap,
        public readonly int $secondsCap,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $consumedAt,
        #[Ulid]
        public readonly string|null $processRunId,
        #[Ulid]
        public readonly string|null $shellRequestId,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(ProcessRun::class)]
        public readonly RelatedResource $processRun = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(ShellRequest::class)]
        public readonly RelatedResource $shellRequest = new RelatedResource(),
    ) {}
}
