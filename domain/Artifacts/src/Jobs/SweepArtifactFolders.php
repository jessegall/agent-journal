<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the folders no copy or artifact names, which a broken program left behind.
 */
#[RunEvery(1440)]
#[Queue('long'), Connection('long')]
final class SweepArtifactFolders implements ShouldQueue
{
    use Queueable;

    /**
     * How many names are looked up at once.
     */
    private const int READ_AT_ONCE = 500;

    /**
     * Looks at every folder.
     */
    public function handle(ReleaseDisk $disk): void
    {
        array_map(
            $this->removeUnnamed($disk, ?),
            array_chunk($disk->releaseIds(), self::READ_AT_ONCE),
        );

        array_map(
            $this->removeKeptOfDeleted($disk, ?),
            array_chunk($disk->keptArtifactIds(), self::READ_AT_ONCE),
        );
    }

    /**
     * Removes those of the folders whose copy is gone.
     *
     * @param  ReleaseDisk  $disk
     * @param  list<string>  $folders
     */
    private function removeUnnamed(ReleaseDisk $disk, array $folders): void
    {
        $named = ArtifactRelease::query()->whereKey($folders)->limit(self::READ_AT_ONCE)->pluck('id')->all();

        array_map($disk->remove(...), array_values(array_diff($folders, $named)));
    }

    /**
     * Removes the kept files of those artifacts that are gone.
     *
     * @param  ReleaseDisk  $disk
     * @param  list<string>  $kept
     */
    private function removeKeptOfDeleted(ReleaseDisk $disk, array $kept): void
    {
        $alive = Artifact::query()->whereKey($kept)->limit(self::READ_AT_ONCE)->pluck('id')->all();

        array_map($disk->removeKept(...), array_values(array_diff($kept, $alive)));
    }
}
