<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\DeleteArtifact;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Artifacts\Jobs\EraseLinkSecret;
use Domain\Artifacts\Jobs\RemoveKeptArtifactFiles;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Generator;

#[Handles(DeleteArtifactCommand::class)]
final readonly class DeleteArtifactHandler extends CommandHandler
{
    private const int ROUND_LIMIT = 500;

    /**
     * Deletes the artifact, which ends its link, and has the folders of its frozen copies and its kept files removed.
     *
     * @param  Artifact  $artifact
     * @return Generator<int, RemoveReleaseFolder|RemoveKeptArtifactFiles|EraseLinkSecret>
     */
    public function handle(Artifact $artifact): Generator
    {
        $releaseIds = ArtifactRelease::query()->forArtifact($artifact->id)->limit(self::ROUND_LIMIT)->pluck('id')->all();

        $sealed = ArtifactLink::findById($artifact->id)
            ->flatMap(static fn (ArtifactLink $link): Option => $link->secret_reference);

        $artifact->delete();

        yield new RemoveKeptArtifactFiles($artifact->id);

        foreach ($sealed as $reference) {
            yield new EraseLinkSecret($artifact->id, $reference);
        }

        foreach ($releaseIds as $releaseId) {
            yield new RemoveReleaseFolder($releaseId);
        }
    }
}
