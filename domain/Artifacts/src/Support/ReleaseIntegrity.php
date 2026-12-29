<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactReleaseScreen;

/**
 * Whether a frozen copy still holds exactly what its manifest says.
 */
final readonly class ReleaseIntegrity
{
    public function __construct(private ReleaseDisk $disk, private ReleaseManifest $manifest) {}

    /**
     * Refuses a copy that no longer holds what its manifest says.
     */
    public function assertIntact(ArtifactRelease $release): void
    {
        if (! $this->isIntact($release)) {
            throw LinkRefused::reviewAgain();
        }
    }

    public function isIntact(ArtifactRelease $release): bool
    {
        $screens = ArtifactReleaseScreen::screensOf($release->id);

        if ($screens === [] || ! $release->isManifest($this->manifest->of($release, $screens))) {
            return false;
        }

        return array_all(
            $screens,
            fn ($screen): bool => $this->disk->read($release->id, $screen->position)
                ->filter(static fn (string $bytes): bool => strlen($bytes) === $screen->length
                    && hash_equals($screen->digest, hash('sha256', $bytes)))
                ->isDefined(),
        );
    }
}
