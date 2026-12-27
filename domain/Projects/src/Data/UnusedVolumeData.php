<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Options\Option;
use Domain\Projects\Enums\VolumeFault;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;

/**
 * An unused volume, why it is unused, what Docker reported about it, and the project whose copy it is when it holds work.
 */
final class UnusedVolumeData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly VolumeFault $fault,
        public readonly string $madeAt,
        #[Ulid]
        public readonly string|Optional $projectId = new Optional(),
        public readonly VolumeInspectionData|Optional $inspection = new Optional(),
        #[Ulid]
        public readonly string|Optional $scratchVolumeId = new Optional(),
        public readonly string|Optional $agentName = new Optional(),
        public readonly string|Optional $installationId = new Optional(),
    ) {}

    /**
     * The own folder of an agent that is deleted, with the name the agent had.
     */
    public static function ofDeletedAgent(VolumeInspection $volume, string $scratchVolumeId, string $agentName): self
    {
        return self::from([
            'name' => $volume->name,
            'fault' => VolumeFault::AgentDeleted,
            'madeAt' => $volume->createdAt,
            'inspection' => VolumeInspectionData::fromVolumeInspection($volume),
            'scratchVolumeId' => $scratchVolumeId,
            'agentName' => $agentName,
            'installationId' => $volume->installationId()->getOrCall(Optional::create(...)),
        ]);
    }

    /**
     * The unused volume as Docker gave it, why it is unused, and the project whose copy it is.
     *
     * @param  VolumeInspection  $volume
     * @param  VolumeFault  $fault
     * @param  Option<string>  $projectId
     * @return UnusedVolumeData
     */
    public static function of(VolumeInspection $volume, VolumeFault $fault, Option $projectId): self
    {
        $inspection = VolumeInspectionData::fromVolumeInspection($volume);
        $project = $projectId->getOrCall(Optional::create(...));

        return new self(
            $volume->name,
            $fault,
            $volume->createdAt,
            $project,
            $inspection,
            installationId: $volume->installationId()->getOrCall(Optional::create(...)),
        );
    }
}
