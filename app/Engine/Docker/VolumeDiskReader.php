<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use Illuminate\Cache\Repository;
use Override;

use function Illuminate\Support\defer;

/**
 * Measures the disk the agents' Docker keeps its volumes on, through one small volume of the installation kept for it.
 */
final readonly class VolumeDiskReader implements Contracts\VolumeDiskReader
{
    /**
     * The id the volume that measures the disk goes by, in the place of a storage and its generation.
     */
    private const string PROBE = '00000000000000000000000000';

    /**
     * Where the last size is kept.
     */
    private const string KEPT_KEY = 'docker.volume-disk';

    /**
     * For how many seconds a size counts as new, and for how many it is still given while a new one is measured after the
     * work that asked. Measuring starts two containers, and those who ask hold a transaction open.
     */
    private const array KEPT_SECONDS = [60, 604800];

    public function __construct(
        private DockerService $docker,
        private DiskSpaceReader $disks,
        private InstallationId $installation,
        private Repository $cache,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function space(): DiskSpace
    {
        $kept = $this->cache->flexible(self::KEPT_KEY, self::KEPT_SECONDS, $this->measure(...));

        return new DiskSpace($kept['totalBytes'], $kept['freeBytes']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastSpace(): Option
    {
        if ($this->cache->has(self::KEPT_KEY)) {
            return new Some($this->space());
        }

        defer($this->space(...), self::KEPT_KEY);

        return new None();
    }

    /**
     * The space as it is now, as the cache keeps it.
     *
     * @return array{totalBytes: int, freeBytes: int}
     */
    private function measure(): array
    {
        $reservation = VolumeReservation::of(
            $this->installation->value(),
            self::PROBE,
            self::PROBE,
            VolumePurpose::DiskProbe->value,
        );

        $probe = $this->docker->ensureVolume($reservation);

        $space = $this->disks->read(MountSource::of($probe->name));

        return [
            'totalBytes' => $space->totalBytes,
            'freeBytes' => $space->freeBytes,
        ];
    }
}
