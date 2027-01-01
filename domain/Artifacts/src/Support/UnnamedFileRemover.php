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

        $named = self::namedAmong($digests);
        $aside = [];

        foreach ($digests as $digest) {
            if (isset($named[$digest])) {
                $this->disk->putBack($digest);
            } elseif ($this->disk->setAside($digest)) {
                $aside[] = $digest;
            }
        }

        // Asked again once they are aside, as one may have been named between the look and the move.
        $namedSince = self::namedAmong($aside);

        foreach ($aside as $digest) {
            if (isset($namedSince[$digest])) {
                $this->disk->putBack($digest);
            } else {
                $this->disk->removeSetAside($digest);
            }
        }

        $this->commands->dispatch(new SettleArtifactFileRemovalsCommand($digests));
    }

    /**
     * Those of the digests that a file, a finished screen or a playing file goes by.
     *
     * @param  list<string>  $digests
     * @return array<string, true>
     */
    private static function namedAmong(array $digests): array
    {
        if ($digests === []) {
            return [];
        }

        return array_fill_keys([
            ...ArtifactFile::query()->forDigests($digests)->toBase()->distinct()->pluck('digest')->all(),
            ...ArtifactScreen::query()->forFiles($digests)->toBase()->distinct()->pluck('file_digest')->all(),
            ...ArtifactPlaying::query()->forFiles($digests)->toBase()->distinct()->pluck('file_digest')->all(),
        ], true);
    }
}
