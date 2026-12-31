<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\FailArtifactRelease;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;

#[Handles(FailArtifactReleaseCommand::class)]
final readonly class FailArtifactReleaseHandler extends CommandHandler
{
    /**
     * Notes it on a copy that still waits.
     */
    public function handle(FailArtifactReleaseCommand $command): void
    {
        $waiting = ArtifactRelease::findById($command->releaseId)
            ->filter(static fn (ArtifactRelease $release): bool => $release->isPreparing());

        if ($waiting->isEmpty()) {
            return;
        }

        $release = $waiting->get();
        $artifact = Artifact::query()->findOrFail($release->artifact_id);

        $release->fail($artifact, $command->fault);
    }
}
