<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;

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
     * @param  Option<string>  $installationId
     * @param  string  $name
     * @param  VolumeFault  $fault
     * @param  string  $madeAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<VolumeInspectionData>  $inspection
     * @param  Option<string>  $agentName
     * @param  Option<int>  $sizeBytes
     * @param  CarbonImmutable  $lookDueAt
     * @param  Option<ProjectResource>  $project
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $projectId,
        public readonly Option $scratchVolumeId,
        public readonly Option $installationId,
        public readonly string $name,
        public readonly VolumeFault $fault,
        public readonly string $madeAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $inspection,
        public readonly Option $agentName,
        public readonly Option $sizeBytes,
        public readonly CarbonImmutable $lookDueAt,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
    ) {}
}
