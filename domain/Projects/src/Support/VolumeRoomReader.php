<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Dto\VolumeRoom;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the room a new volume gets on the disk of this installation.
 */
#[Scoped]
final readonly class VolumeRoomReader
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The room as it is now.
     */
    public function room(): VolumeRoom
    {
        $space = new Some($this->disk->space());

        return new VolumeRoom(Installation::of($this->installation), $space, $this->neededBytes);
    }

    /**
     * The room as it was measured last, for a request that must not wait for Docker.
     */
    public function lastRoom(): VolumeRoom
    {
        return new VolumeRoom(Installation::of($this->installation), $this->disk->lastSpace(), $this->neededBytes);
    }
}
