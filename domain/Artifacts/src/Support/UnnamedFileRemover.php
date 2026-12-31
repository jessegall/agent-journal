<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Artifacts\Commands\SettleArtifactFileRemovals\SettleArtifactFileRemovalsCommand;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Models\ArtifactScreen;

/**
 * Removes the kept bytes that nothing goes by any more.
 */
final readonly class UnnamedFileRemover
{
    public function __construct(private ArtifactDisk $disk, private CommandBus $commands) {}

    /**
     * Removes each file of the digests that no file, finished screen or playing file names, and ends what was owed for them.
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
            ...ArtifactPlaying::query()->forFiles($digests)->toBase()->pluck('file_digest')->all(),
        ];

        foreach ($digests as $digest) {
            if (in_array($digest, $named, true)) {
                $this->disk->putBack($digest);
            } else {
                $this->disk->remove($digest, self::isNamed(...));
            }
        }

        $this->commands->dispatch(new SettleArtifactFileRemovalsCommand($digests));
    }

    /**
     * Whether a file, a finished screen or a playing file still goes by the digest.
     */
    private static function isNamed(string $digest): bool
    {
        return ArtifactFile::query()->forDigests([$digest])->exists()
            || ArtifactScreen::query()->forFiles([$digest])->exists()
            || ArtifactPlaying::query()->forFiles([$digest])->exists();
    }
}
