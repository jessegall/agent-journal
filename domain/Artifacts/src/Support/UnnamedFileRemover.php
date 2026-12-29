<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;

/**
 * Removes the kept bytes that nothing goes by any more.
 */
final readonly class UnnamedFileRemover
{
    public function __construct(private ArtifactDisk $disk) {}

    /**
     * Removes each file of the digests that no file and no finished screen names.
     *
     * @param  list<string>  $digests
     */
    public function remove(array $digests): void
    {
        if ($digests === []) {
            return;
        }

        $named = [
            ...ArtifactFile::query()->forDigests($digests)->textsOf('digest'),
            ...ArtifactScreen::query()->forFiles($digests)->toBase()->pluck('file_digest')->all(),
        ];

        foreach (array_diff($digests, $named) as $digest) {
            $this->disk->remove($digest, self::isNamed(...));
        }
    }

    /**
     * Whether a file or a finished screen still goes by the digest.
     */
    private static function isNamed(string $digest): bool
    {
        return ArtifactFile::query()->forDigests([$digest])->exists()
            || ArtifactScreen::query()->forFiles([$digest])->exists();
    }
}
