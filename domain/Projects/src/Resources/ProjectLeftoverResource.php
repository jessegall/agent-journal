<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Data\LeftoverBackupData;
use Domain\Projects\Data\LeftoverVolumeData;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What is left of a deleted project, and whether it is cleaned up.
 */
#[Generated('resource-shapes')]
final class ProjectLeftoverResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $actorId
     * @param  string  $projectName
     * @param  int  $projectNumber
     * @param  list<LeftoverBackupData>  $backups
     * @param  list<LeftoverVolumeData>  $volumes
     * @param  list<string>  $folderGrants
     * @param  bool  $isCleaned
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $actorId,
        public readonly string $projectName,
        public readonly int $projectNumber,
        #[DataCollectionOf(LeftoverBackupData::class)]
        public readonly array $backups,
        #[DataCollectionOf(LeftoverVolumeData::class)]
        public readonly array $volumes,
        public readonly array $folderGrants,
        public readonly bool $isCleaned,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
    ) {}
}
