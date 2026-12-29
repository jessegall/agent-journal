<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Commands\RemoveArtifactFiles\RemoveArtifactFilesCommand;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\ArtifactDisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the files that no version has had for an hour: of a publish that broke off, and of versions that are gone.
 */
#[RunEvery(5)]
final class SweepArtifactFiles implements ShouldQueue
{
    use Queueable;

    private const int ROUND_LIMIT = 500;

    /**
     * Gives back their room, and removes each file no other version names.
     */
    public function handle(CommandBus $commands, ArtifactDisk $disk): void
    {
        $due = CarbonImmutable::now()->subHour();

        $disk->removeHeldSince($due);

        $files = ArtifactFile::query()->withoutVersionSince($due)->limit(self::ROUND_LIMIT)->get(['id', 'digest']);

        if ($files->isEmpty()) {
            return;
        }

        $commands->dispatch(new RemoveArtifactFilesCommand(array_values($files->modelKeys())));

        $digests = $files->pluck('digest')->unique()->values()->all();

        $named = [
            ...ArtifactFile::query()->forDigests($digests)->textsOf('digest'),
            ...ArtifactScreen::query()->forFiles($digests)->toBase()->pluck('file_digest')->all(),
        ];

        foreach (array_diff($digests, $named) as $digest) {
            $disk->remove($digest, self::isNamed(...));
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
