<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Artifacts\Commands\FailArtifactRelease\FailArtifactReleaseCommand;
use Domain\Artifacts\Commands\FinishArtifactRelease\FinishArtifactReleaseCommand;
use Domain\Artifacts\Commands\RemakeStillScreens\RemakeStillScreensCommand;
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
use Throwable;

/**
 * Makes the frozen copy a person waits to review, on the worker for long jobs. While screens of the version are still
 * being made it ends, and the write of the last one starts it again.
 */
final class MakeArtifactRelease implements BusMessage, ShouldQueue
{
    public string $connection = 'long';

    public string $queue = 'screens';

    public int $tries = 3;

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

            if ($stale !== []) {
                $screenIds = array_map(static fn (ArtifactScreen $screen): string => $screen->id, array_values($stale));

                if ($commands->dispatch(new RemakeStillScreensCommand($screenIds))) {
                    return;
                }

                $screens = $this->screensOf($release);
            }

            if (self::isAnyWaiting($screens)) {
                return;
            }

            if (! self::isAllShown($screens)) {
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

    /**
     * Whether one of the screens still waits to be drawn.
     *
     * @param  array<array-key, ArtifactScreen>  $screens
     * @return bool
     */
    private static function isAnyWaiting(array $screens): bool
    {
        return array_any($screens, static fn (ArtifactScreen $screen): bool => $screen->isWaiting());
    }

    /**
     * Whether there are screens and each of them is shown.
     *
     * @param  array<array-key, ArtifactScreen>  $screens
     * @return bool
     */
    private static function isAllShown(array $screens): bool
    {
        return $screens !== [] && array_all($screens, self::isShown(...));
    }

    /**
     * Whether the screen is shown.
     */
    private static function isShown(ArtifactScreen $screen): bool
    {
        return $screen->state === ScreenState::Shown;
    }
}
