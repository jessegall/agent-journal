<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Dto\VolumeRoom;
use Illuminate\Container\Attributes\Config;

/**
 * Reads the room a new volume gets on the disk of this installation.
 */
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
        return new VolumeRoom(Installation::of($this->installation), $this->disk->space(), $this->neededBytes);
    }
}
