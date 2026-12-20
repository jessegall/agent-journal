<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Settings\Contracts\InstallationId;
use Override;

/**
 * Measures the disk the agents' Docker keeps its volumes on, through one small volume of the installation kept for it.
 */
final readonly class VolumeDiskReader implements Contracts\VolumeDiskReader
{
    /**
     * The id the volume that measures the disk goes by, in the place of a storage and its generation.
     */
    private const string PROBE = '00000000000000000000000000';

    public function __construct(
        private DockerService $docker,
        private DiskSpaceReader $disks,
        private InstallationId $installation,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function space(): DiskSpace
    {
        $reservation = VolumeReservation::of(
            $this->installation->value(),
            self::PROBE,
            self::PROBE,
            VolumePurpose::DiskProbe->value,
        );

        $probe = $this->docker->ensureVolume($reservation);

        return $this->disks->read(MountSource::of($probe->name));
    }
}
