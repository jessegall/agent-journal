<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Artifacts\Commands\FailArtifactRelease\FailArtifactReleaseCommand;
use Domain\Artifacts\Commands\FinishArtifactRelease\FinishArtifactReleaseCommand;
use Domain\Artifacts\Commands\RemakeStillScreen\RemakeStillScreenCommand;
use Domain\Artifacts\Enums\ReleaseFault;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\ReleaseMaker;
use Domain\Artifacts\Support\StillRules;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Makes the frozen copy a person waits to review, on the worker for long jobs. While screens of the version are still
 * being made it comes back for them.
 */
final class MakeArtifactRelease implements BusMessage, ShouldQueue
{
    use InteractsWithQueue;

    private const int WAIT_SECONDS = 5;

    public string $connection = 'long';

    public string $queue = 'screens';

    public int $tries = 60;

    public function __construct(public string $releaseId) {}

    /**
     * Makes the copy once every screen of the version is one the writer of now made.
     */
    public function handle(CommandBus $commands, ReleaseMaker $maker, StillRules $rules): void
    {
        foreach (ArtifactRelease::findById($this->releaseId) as $release) {
            if (! $release->isPreparing()) {
                return;
            }

            $screens = $this->screensOf($release);
            $number = $rules->number();
            $stale = array_filter($screens, static fn (ArtifactScreen $screen): bool => $screen->isStale($number));

            foreach ($stale as $screen) {
                $commands->dispatch(new RemakeStillScreenCommand($screen->id));
            }

            if ($stale !== [] || array_any($screens, static fn (ArtifactScreen $screen): bool => $screen->isWaiting())) {
                $this->release(self::WAIT_SECONDS);

                return;
            }

            $isShown = $screens !== [] && array_all(
                $screens,
                static fn (ArtifactScreen $screen): bool => $screen->state === ScreenState::Shown,
            );

            if (! $isShown) {
                $commands->dispatch(new FailArtifactReleaseCommand($release->id, ReleaseFault::ScreenNotShown));

                return;
            }

            $outcome = $maker->make($release, $screens);

            foreach ($outcome->fault as $fault) {
                $commands->dispatch(new FailArtifactReleaseCommand($release->id, $fault));

                return;
            }

            $commands->dispatch(new FinishArtifactReleaseCommand($release->id, $outcome->screens));
        }
    }

    /**
     * A job that broke leaves the review as not made, so the person can try again.
     */
    public function failed(Throwable $failure): void
    {
        app(CommandBus::class)->dispatch(new FailArtifactReleaseCommand($this->releaseId, ReleaseFault::NotMade));
    }

    /**
     * The screens of the version the copy is of, in their order.
     *
     * @param  ArtifactRelease  $release
     * @return list<ArtifactScreen>
     */
    private function screensOf(ArtifactRelease $release): array
    {
        $version = ArtifactVersion::queryUnder(Artifact::query())
            ->where('artifact_id', $release->artifact_id)->where('number', $release->version)->first();

        if ($version === null) {
            return [];
        }

        return ArtifactScreen::query()->forVersion($version->id)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get()
            ->values()->all();
    }
}
