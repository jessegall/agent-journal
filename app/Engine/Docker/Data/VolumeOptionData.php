<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * The options of a volume mount that shows one folder of the volume: the folder, and that Docker copies nothing of the
 * image into it.
 */
final class VolumeOptionData extends JournalData
{
    public function __construct(
        #[MapOutputName('Subpath')]
        public readonly string $subpath,
        #[MapOutputName('NoCopy')]
        public readonly bool $isNoCopy,
    ) {}
}
