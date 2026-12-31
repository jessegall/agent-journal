<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Artifacts\Commands\ClaimPlayingFile\ClaimPlayingFileCommand;
use Domain\Artifacts\Commands\RecordPlayingFile\RecordPlayingFileCommand;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\Support\StillScreenMaker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

/**
 * Writes the playing file of a version in a container, on the worker of the screens.
 */
final class MakePlayingFile implements Job, ShouldQueue
{
    public string $connection = 'long';

    public string $queue = 'screens';

    public function __construct(public string $versionId) {}

    /**
     * Claims it, writes it and records what came back.
     */
    public function handle(CommandBus $commands, StillScreenMaker $maker, StillRules $rules): void
    {
        $claimId = (string) Str::ulid();

        if (! $commands->dispatch(new ClaimPlayingFileCommand($this->versionId, $claimId))) {
            return;
        }

        $screens = ArtifactScreen::query()->forVersion($this->versionId)->limit(ArtifactLimits::SCREEN_LIMIT)
            ->get()->values()->all();

        // Taken before the container starts, so a writer that changes meanwhile leaves the file stale.
        $number = $rules->number();

        foreach (ArtifactPlaying::query()->forVersion($this->versionId)->option() as $playing) {
            $outcome = $maker->playingFile($this->versionId, $playing->id, $screens);

            $commands->dispatch(new RecordPlayingFileCommand($this->versionId, $claimId, $outcome, $number));
        }
    }
}
