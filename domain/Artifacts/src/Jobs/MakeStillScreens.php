<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Artifacts\Commands\ClaimStillScreens\ClaimStillScreensCommand;
use Domain\Artifacts\Commands\RecordStillScreens\RecordStillScreensCommand;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\Support\StillScreenMaker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

/**
 * Writes the next screens of an actor in one container, on the worker for long jobs and never the ordinary one.
 */
final class MakeStillScreens implements Job, ShouldQueue
{
    public string $connection = 'long';

    public function __construct(public string $actorId) {}

    /**
     * Claims them, writes them and records what came back.
     */
    public function handle(CommandBus $commands, StillScreenMaker $maker, StillRules $rules): void
    {
        $claimId = (string) Str::ulid();

        $commands->dispatch(new ClaimStillScreensCommand($this->actorId, $claimId));

        $screens = ArtifactScreen::query()->claimedBy($claimId)->get();

        foreach ($screens->take(1) as $first) {
            // Taken before the container starts, so a writer that changes meanwhile leaves the screen stale.
            $number = $rules->number();

            $outcomes = $maker->make($first->version_id, $screens->values()->all());

            $record = new RecordStillScreensCommand($this->actorId, $claimId, $first->version_id, $outcomes, $number);

            $commands->dispatch($record);
        }
    }
}
