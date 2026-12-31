<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RecordPlayingFile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Models\ArtifactVersion;

#[Handles(RecordPlayingFileCommand::class)]
final readonly class RecordPlayingFileHandler extends CommandHandler
{
    /**
     * Records it, keeps its bytes as long as the version and says on open pages that it is there.
     */
    public function handle(RecordPlayingFileCommand $command): void
    {
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($command->versionId)->option();
        $playing = ArtifactPlaying::query()->forVersion($command->versionId)->option();

        foreach ($version as $made) {
            foreach ($playing as $waiting) {
                if (! $waiting->record($command->outcome, $command->claimId, $command->rules)) {
                    return;
                }

                foreach ($command->outcome->fileDigest as $digest) {
                    ArtifactFile::finished($made->actor_id, $digest, $command->outcome->fileSize, new Some($made));
                }

                $made->root->announceRemade($made);
            }
        }
    }
}
