<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Resources\ScratchVolumeResource;
use Domain\Projects\Enums\VolumeFault;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A volume that needs a look.
 */
final class UnusedVolumeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  VolumeFault  $fault
     * @param  string  $madeAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $projectId
     * @param  Option<VolumeInspectionData>  $inspection
     * @param  Option<string>  $scratchVolumeId
     * @param  Option<string>  $agentName
     * @param  Option<ProjectResource>  $project
     * @param  Option<ScratchVolumeResource>  $scratchVolume
     * @param  Option<ProjectStorageResource>  $storage
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly VolumeFault $fault,
        public readonly string $madeAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $projectId = new None(),
        public readonly Option $inspection = new None(),
        public readonly Option $scratchVolumeId = new None(),
        public readonly Option $agentName = new None(),
        public readonly Option $project = new None(),
        public readonly Option $scratchVolume = new None(),
        public readonly Option $storage = new None(),
    ) {}
}
