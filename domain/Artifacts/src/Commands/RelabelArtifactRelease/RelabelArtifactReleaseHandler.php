<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RelabelArtifactRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\ReleaseManifestData;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactReleaseScreen;
use Domain\Artifacts\Support\LinkSharer;
use Domain\Artifacts\Support\ReleaseManifest;

#[Handles(RelabelArtifactReleaseCommand::class)]
final readonly class RelabelArtifactReleaseHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer, private ReleaseManifest $manifest) {}

    /**
     * Writes the words on the reviewer's own open copy, which gives it a new manifest.
     */
    public function handle(RelabelArtifactReleaseCommand $command, Actor $actor, Artifact $artifact): void
    {
        $person = $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        $release = ArtifactRelease::query()->forArtifact($artifact->id)->reviewOpen()->pending()
            ->whereKey($command->releaseId)->where('reviewer_actor_id', $person->actorId())
            ->where('state', ReleaseState::Ready)->option()
            ->getOrThrow(LinkRefused::reviewAgain());

        ArtifactReleaseScreen::recaptionAll($release, $command->labels);

        $release->retitle($command->labels);

        $manifest = ReleaseManifestData::from(['manifestHash' => $this->manifest->ofStored($release)]);

        $release->seal($artifact, $manifest);
    }
}
