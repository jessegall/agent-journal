<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\DeleteArtifact;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Generator;

#[Handles(DeleteArtifactCommand::class)]
final readonly class DeleteArtifactHandler extends CommandHandler
{
    private const int ROUND_LIMIT = 500;

    /**
     * Deletes the artifact, which ends its link, and has the folders of its frozen copies removed.
     *
     * @param  DeleteArtifactCommand  $command
     * @param  Artifact  $artifact
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function handle(DeleteArtifactCommand $command, Artifact $artifact): Generator
    {
        $releaseIds = ArtifactRelease::query()->forArtifact($artifact->id)->limit(self::ROUND_LIMIT)->pluck('id')->all();

        $artifact->delete();

        foreach ($releaseIds as $releaseId) {
            yield new RemoveReleaseFolder($releaseId);
        }
    }
}
