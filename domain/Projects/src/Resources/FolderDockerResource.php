<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;

/**
 * A project folder's own Docker: which folder it belongs to, and how far its lifecycle is.
 */
#[Generated('resource-shapes')]
final class FolderDockerResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  Option<string>  $writerId
     * @param  Option<string>  $actorId
     * @param  Option<string>  $firstActorId
     * @param  string  $generation
     * @param  ProjectDockerStatus  $status
     * @param  CarbonImmutable  $usedAt
     * @param  int  $grantVersion
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $hasOtherActors
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $storageId,
        public readonly Option $writerId,
        public readonly Option $actorId,
        public readonly Option $firstActorId,
        public readonly string $generation,
        public readonly ProjectDockerStatus $status,
        public readonly CarbonImmutable $usedAt,
        public readonly int $grantVersion,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $hasOtherActors,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
    ) {}
}
