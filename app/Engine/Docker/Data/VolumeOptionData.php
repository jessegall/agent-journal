<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Optional;

/**
 * The options of a volume mount that shows one folder of the volume: the folder, that Docker copies nothing of the image
 * into it, and the folder of the machine the volume stands for, when it does.
 */
final class VolumeOptionData extends JournalData
{
    public function __construct(
        #[MapOutputName('Subpath')]
        public readonly string $subpath,
        #[MapOutputName('NoCopy')]
        public readonly bool $isNoCopy,
        #[MapOutputName('DriverConfig')]
        public readonly VolumeDriverData|Optional $driver,
    ) {}
}
