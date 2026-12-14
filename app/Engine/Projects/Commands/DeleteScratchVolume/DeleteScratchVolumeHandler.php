<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\DeleteScratchVolume;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Projects\Data\DeleteScratchVolumeData;
use App\Engine\Projects\Jobs\RemoveScratchVolume;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchFolderReader;
use Generator;

#[Handles(DeleteScratchVolumeCommand::class)]
final readonly class DeleteScratchVolumeHandler extends CommandHandler
{
    public function __construct(private ScratchFolderReader $folders) {}

    /**
     * Forgets the volume, so the agent's next start makes a new one, and has the volume itself removed after the commit.
     */
    public function handle(ScratchVolume $scratchVolume, DeleteScratchVolumeData $data): Generator
    {
        $folder = $this->folders->folderOf($scratchVolume->asResource());

        $scratchVolume->deleteAgreed($folder, $data);

        foreach ($folder as $agreed) {
            yield new RemoveScratchVolume($agreed->volume, $data->agreedDigest);
        }

        return $scratchVolume;
    }
}
