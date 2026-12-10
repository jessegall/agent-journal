<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Projects\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Projects\Resources\ProjectExportAttemptResource;

/**
 * A folder on another machine linked to the journal: its project, the machine's name and the folder's path there.
 *
 * @deprecated
 */
#[TypeScript]
final class HostMachineFolderResource extends Resource
{
    /**
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, ProjectExportAttemptResource>  $reportingAttempts
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $hostMachineName,
        public readonly string $path,
        public readonly CarbonImmutable|null $createdAt = null,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(ProjectExportAttemptResource::class)]
        public readonly Collection $reportingAttempts = new Collection(),
    ) {}
}
