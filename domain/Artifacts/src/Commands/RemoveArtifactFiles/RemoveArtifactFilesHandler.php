<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemoveArtifactFiles;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactFileRemoval;

#[Handles(RemoveArtifactFilesCommand::class)]
final readonly class RemoveArtifactFilesHandler extends CommandHandler
{
    /**
     * Gives back the room, and owes the removal of the bytes.
     */
    public function handle(RemoveArtifactFilesCommand $command): void
    {
        ArtifactFileRemoval::owe(ArtifactFile::release($command->fileIds));
    }
}
