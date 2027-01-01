<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactReleaseScreen;

/**
 * Whether a frozen copy still holds exactly what its manifest says.
 */
final readonly class ReleaseIntegrity
{
    public function __construct(private ReleaseDisk $disk, private ReleaseManifest $manifest) {}

    /**
     * Whether the manifest and every file of the copy are as they were made.
     */
    public function isIntact(ArtifactRelease $release): bool
    {
        $screens = ArtifactReleaseScreen::screensOf($release->id);

        if ($screens === [] || ! $release->isManifest($this->manifest->of($release->asResource(), $screens, $release->play()))) {
            return false;
        }

        return array_all($screens, $this->isKept($release->id, ?)) && $this->isPlayKept($release);
    }

    /**
     * Whether the playing file, when the copy has one, is still the one it was made with.
     */
    private function isPlayKept(ArtifactRelease $release): bool
    {
        foreach ($release->play() as $play) {
            return $this->disk->readPlay($release->id)
                ->filter(static fn (string $bytes): bool => strlen($bytes) === $play->length
                    && hash_equals($play->digest, hash('sha256', $bytes)))
                ->isDefined();
        }

        return true;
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
