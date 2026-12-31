<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ClaimPlayingFile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactPlaying;

#[Handles(ClaimPlayingFileCommand::class)]
final readonly class ClaimPlayingFileHandler extends CommandHandler
{
    /**
     * Claims it.
     */
    public function handle(ClaimPlayingFileCommand $command): bool
    {
        return ArtifactPlaying::claim($command->versionId, $command->claimId);
    }
}
