<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Resources\ArtifactVersionResource;
use Generator;

/**
 * Starts again the copy that waits for screens, when a change of the screens may let it go on.
 */
final readonly class WaitingReleases
{
    /**
     * The copy of the version, once none of its screens waits or is being drawn.
     *
     * @param  ArtifactVersionResource  $version
     * @return Generator<int, MakeArtifactRelease>
     */
    public function ofDrawn(ArtifactVersionResource $version): Generator
    {
        foreach (ArtifactRelease::preparingOf($version->artifactId) as $release) {
            if ($release->version === $version->number && ArtifactScreen::pendingVersionsAmong([$version->id]) === []) {
                yield new MakeArtifactRelease($release->id);
            }
        }
    }

    /**
     * The copy of the artifact, as a new version gives up the drawing of the screens it may wait for.
     *
     * @param  string  $artifactId
     * @return Generator<int, MakeArtifactRelease>
     */
    public function ofArtifact(string $artifactId): Generator
    {
        foreach (ArtifactRelease::preparingOf($artifactId) as $release) {
            yield new MakeArtifactRelease($release->id);
        }
    }
}
