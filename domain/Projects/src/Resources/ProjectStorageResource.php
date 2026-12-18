<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A folder or volume that holds files of a project.
 */
#[Generated('resource-shapes')]
final class ProjectStorageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  StorageType  $type
     * @param  string  $location
     * @param  string  $generation
     * @param  ProjectStorageStatus  $status
     * @param  Option<int>  $freeBytes
     * @param  Option<int>  $totalBytes
     * @param  Option<string>  $checkedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<VolumeInspectionData>  $volume
     * @param  Option<string>  $note
     * @param  Option<string>  $identity
     * @param  VolumePurpose  $purpose
     * @param  int  $format
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly StorageType $type,
        public readonly string $location,
        #[Ulid]
        public readonly string $generation,
        public readonly ProjectStorageStatus $status,
        public readonly Option $freeBytes,
        public readonly Option $totalBytes,
        public readonly Option $checkedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $volume,
        public readonly Option $note,
        public readonly Option $identity,
        public readonly VolumePurpose $purpose,
        public readonly int $format,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
    ) {}
}
