<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A folder or volume that holds files of a project.
 */
final class ProjectStorageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  StorageType  $type
     * @param  string  $location
     * @param  string  $generation
     * @param  ProjectStorageStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  VolumePurpose  $purpose
     * @param  int  $format
     * @param  Option<int>  $freeBytes
     * @param  Option<int>  $totalBytes
     * @param  Option<string>  $checkedAt
     * @param  Option<VolumeInspectionData>  $volume
     * @param  Option<string>  $note
     * @param  Option<string>  $identity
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
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly VolumePurpose $purpose,
        public readonly int $format,
        public readonly Option $freeBytes = new None(),
        public readonly Option $totalBytes = new None(),
        public readonly Option $checkedAt = new None(),
        public readonly Option $volume = new None(),
        public readonly Option $note = new None(),
        public readonly Option $identity = new None(),
        public readonly Option $root = new None(),
    ) {}
}
