<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Dto\ReleaseScreen;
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

    /**
     * @param  ArtifactRelease  $release
     * @return bool
     */
    public function isIntact(ArtifactRelease $release): bool
    {
        $screens = ArtifactReleaseScreen::screensOf($release->id);

        if ($screens === [] || ! $release->isManifest($this->manifest->of($release, $screens))) {
            return false;
        }

        return array_all($screens, $this->isKept($release->id, ?));
    }

    /**
     * Whether the bytes of the screen are still the ones the release was made with.
     */
    private function isKept(string $releaseId, ReleaseScreen $screen): bool
    {
        return $this->disk->read($releaseId, $screen->position)
            ->filter(self::isTheFileOf(?, $screen))
            ->isDefined();
    }

    /**
     * Whether the bytes have the length and digest of the screen.
     */
    private static function isTheFileOf(string $bytes, ReleaseScreen $screen): bool
    {
        return strlen($bytes) === $screen->length && hash_equals($screen->digest, hash('sha256', $bytes));
    }
}
