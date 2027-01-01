<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Commands\RemoveArtifactFiles\RemoveArtifactFilesCommand;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactFileRemoval;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\UnnamedFileRemover;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the files that no version has had for an hour: of a publish that broke off, and of versions that are gone.
 */
#[RunEvery(5)]
#[Queue('long'), Connection('long')]
final class SweepArtifactFiles implements ShouldQueue
{
    use Queueable;

    private const int ROUND_LIMIT = 500;

    /**
     * How long a round of this job comes apart, so a held file is gone within the hour.
     */
    private const int ROUND_MINUTES = 5;

    /**
     * Gives back their room, and removes each file no other version names, also those a lost worker still owes.
     */
    public function handle(CommandBus $commands, ArtifactDisk $disk, UnnamedFileRemover $remover): void
    {
        $due = CarbonImmutable::now()->subHour();

        $disk->removeHeldSince($due->addMinutes(self::ROUND_MINUTES));

        $files = ArtifactFile::query()->withoutVersionSince($due)->limit(self::ROUND_LIMIT)->get(['id']);

        if ($files->isNotEmpty()) {
            $commands->dispatch(new RemoveArtifactFilesCommand(array_values($files->modelKeys())));
        }

        $remover->remove(ArtifactFileRemoval::dueDigests(self::ROUND_LIMIT));
    }
}
