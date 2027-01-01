<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PreviewArtifactRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Dto\PreviewKey;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkSharer;

#[Handles(PreviewArtifactReleaseCommand::class)]
final readonly class PreviewArtifactReleaseHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer) {}

    /**
     * Keeps the key of the person for a ready copy that can be played.
     */
    public function handle(PreviewArtifactReleaseCommand $command, Actor $actor, Artifact $artifact): void
    {
        $person = $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        ArtifactRelease::query()->forArtifact($artifact->id)->whereKey($command->releaseId)->option()
            ->filter(static fn (ArtifactRelease $release): bool => $release->isPreviewableBy($person))
            ->getOrThrow(LinkRefused::reviewAgain())
            ->startPreview($person, new PreviewKey($command->previewDigest));
    }
}
