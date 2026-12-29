<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemoveArtifactFiles;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactFile;

#[Handles(RemoveArtifactFilesCommand::class)]
final readonly class RemoveArtifactFilesHandler extends CommandHandler
{
    /**
     * Gives back the room.
     */
    public function handle(RemoveArtifactFilesCommand $command): void
    {
        ArtifactFile::release($command->fileIds);
    }
}
