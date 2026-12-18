<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\FolderSnapshotReader;
use App\Engine\Projects\Dto\ScratchFolder;
use App\Engine\Projects\Resources\ScratchVolumeResource;
use App\Engine\Settings\Contracts\InstallationId;

/**
 * Reads an agent's own folder as Docker holds it now.
 */
final readonly class ScratchFolderReader
{
    public function __construct(
        private DockerService $docker,
        private FolderSnapshotReader $snapshots,
        private InstallationId $installation,
    ) {}

    /**
     * The folder of the scratch volume; none when Docker does not hold the volume.
     *
     * @param  ScratchVolumeResource  $scratch
     * @return Option<ScratchFolder>
     */
    public function folderOf(ScratchVolumeResource $scratch): Option
    {
        $reservation = VolumeReservation::of(
            $this->installation->value(),
            $scratch->id,
            $scratch->generation,
            VolumePurpose::Scratch,
        );

        return $this->docker->inspectVolume($reservation->name())->map($this->readFolder(...));
    }

    /**
     * What the volume holds and whether a container has it mounted.
     */
    private function readFolder(VolumeInspection $volume): ScratchFolder
    {
        return ScratchFolder::from([
            'volume' => VolumeInspectionData::from($volume),
            'isInUse' => $this->docker->isVolumeInUse($volume->name),
            'snapshot' => $this->snapshots->snapshotOf($volume->name),
        ]);
    }
}
