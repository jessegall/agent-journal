<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Options\Option;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\Resources\ScratchVolumeResource;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A volume that needs a look.
 */
#[Generated('resource-shapes')]
final class UnusedVolumeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $projectId
     * @param  Option<string>  $scratchVolumeId
     * @param  string  $name
     * @param  VolumeFault  $fault
     * @param  string  $madeAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<VolumeInspectionData>  $inspection
     * @param  Option<string>  $agentName
     * @param  Option<ProjectResource>  $project
     * @param  Option<ScratchVolumeResource>  $scratchVolume
     * @param  Option<ProjectStorageResource>  $storage
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly Option $projectId,
        public readonly Option $scratchVolumeId,
        public readonly string $name,
        public readonly VolumeFault $fault,
        public readonly string $madeAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $inspection,
        public readonly Option $agentName,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
        #[RelatedResourceOf(ScratchVolume::class)]
        public readonly Option $scratchVolume,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $storage,
    ) {}
}
