<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Artifacts\Commands\SweepArtifactLinks\SweepArtifactLinksCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Ends expired links and abandoned reviews, and removes the folders no copy or artifact names.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class SweepArtifactLinks implements ShouldQueue
{
    use Queueable;

    private const int ROUND_LIMIT = 500;

    /**
     * Sweeps a bounded number.
     */
    public function handle(CommandBus $commands, ReleaseDisk $disk): void
    {
        $commands->dispatch(new SweepArtifactLinksCommand());

        $this->removeUnnamedFolders($disk);
        $this->removeKeptOfDeletedArtifacts($disk);
    }

    /**
     * Removes the folders of copies that are gone.
     */
    private function removeUnnamedFolders(ReleaseDisk $disk): void
    {
        $folders = array_slice($disk->releaseIds(), 0, self::ROUND_LIMIT);

        if ($folders === []) {
            return;
        }

        $named = ArtifactRelease::query()->whereKey($folders)->limit(self::ROUND_LIMIT)->pluck('id')->all();

        array_map($disk->remove(...), array_values(array_diff($folders, $named)));
    }

    /**
     * Removes the kept files of artifacts that are gone.
     */
    private function removeKeptOfDeletedArtifacts(ReleaseDisk $disk): void
    {
        $kept = array_slice($disk->keptArtifactIds(), 0, self::ROUND_LIMIT);

        if ($kept === []) {
            return;
        }

        $alive = Artifact::query()->whereKey($kept)->limit(self::ROUND_LIMIT)->pluck('id')->all();

        array_map($disk->removeKept(...), array_values(array_diff($kept, $alive)));
    }
}
