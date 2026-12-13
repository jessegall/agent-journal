<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\DiskSpace;
use App\Engine\Docker\Dtos\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use App\Engine\Settings\InstallationId;

/**
 * Measures the disk the agents' Docker keeps its volumes on, through one small volume of the installation kept for it.
 */
final readonly class VolumeDiskReader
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
     * The space of that disk.
     *
     * @return DiskSpace
     *
     * @throws DiskUnreachable when the agents' Docker does not answer
     */
    public function space(): DiskSpace
    {
        $reservation = VolumeReservation::from([
            'installationId' => $this->installation->value(),
            'storageId' => self::PROBE,
            'generationId' => self::PROBE,
            'purpose' => VolumePurpose::DiskProbe,
        ]);

        $probe = $this->docker->ensureVolume($reservation);

        return $this->disks->read($probe->name);
    }
}
