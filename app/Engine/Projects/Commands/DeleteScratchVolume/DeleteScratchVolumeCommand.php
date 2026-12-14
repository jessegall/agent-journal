<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\DeleteScratchVolume;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Projects\Data\DeleteScratchVolumeData;
use App\Engine\Projects\Models\ScratchVolume;

/**
 * Deletes the files an agent keeps in its own folder, once the user saw them and agreed to lose them.
 */
final readonly class DeleteScratchVolumeCommand extends Command
{
    public function __construct(
        #[Target(ScratchVolume::class)]
        public string $scratchVolumeId,
        public DeleteScratchVolumeData $data,
    ) {}
}
