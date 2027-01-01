<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\RemakeStillScreens\RemakeStillScreensCommand;
use Domain\Artifacts\Http\Requests\ShowStillScreenRequest;
use Domain\Artifacts\Http\ScreenAnswer;
use Domain\Artifacts\Http\ScreenLine;
use Domain\Artifacts\Http\ScreenRedirect;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\System\SystemDrawing;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Gives a still screen to a frame of the journal whose viewer may read the artifact, and nobody else.
 */
final readonly class ShowStillScreenController
{
    public function __construct(
        private CurrentActor $current,
        private Gate $gate,
        private StillRules $rules,
        private ArtifactDisk $disk,
        private CommandBus $commands,
        private UrlGenerator $urls,
        private SystemDrawing $drawing,
    ) {}

    /**
     * The screen, the line that stands in its place, or the page of the artifact for a direct visit.
     */
    public function __invoke(ShowStillScreenRequest $request): ScreenAnswer|ScreenRedirect
    {
        if (! $request->isFramed() && ! $request->isVisit()) {
            return ScreenLine::Refused->answer();
        }

        if ($request->isFramed() && ! $request->isFromJournal()) {
            return ScreenLine::Reload->answer();
        }

        foreach ($this->readableScreen($request->screenId()) as [$screen, $artifactId]) {
            if ($request->isVisit()) {
                return new ScreenRedirect($this->urls->route('artifacts.show', $artifactId));
            }

            return $this->contentOf($screen, $request);
        }

        if ($request->namesScreen()) {
            return ScreenLine::Gone->answer();
        }

        return ScreenLine::Refused->answer();
    }

    /**
     * The screen of the id with the id of its artifact; none when there is none or the viewer may not read it.
     *
     * @param  string  $id
     * @return Option<array{ArtifactScreen, string}>
     */
    private function readableScreen(string $id): Option
    {
        if (! Str::isUlid($id)) {
            return new None();
        }

        return $this->current->acting()->flatMap($this->screenReadBy(?, $id));
    }

    /**
     * @param  Actor  $viewer
     * @param  string  $id
     * @return Option<array{ArtifactScreen, string}>
     */
    private function screenReadBy(Actor $viewer, string $id): Option
    {
        $gate = $this->gate->forUser($viewer);

        return ArtifactScreen::findById($id)->flatMap(self::withReadArtifact(?, $gate));
    }

    /**
     * The finished file of the screen, only when the writer of now made it; else why it is not there.
     */
    private function contentOf(ArtifactScreen $screen, ShowStillScreenRequest $request): ScreenAnswer
    {
        $rules = $this->rules->number();

        if ($screen->isStale($rules)) {
            $this->commands->dispatch(new RemakeStillScreensCommand([$screen->id]));

            return ScreenLine::GettingReady->answer();
        }

        if ($screen->isTriedAgain()) {
            return ScreenLine::Busy->answer();
        }

        if ($screen->isWaiting()) {
            return ScreenLine::GettingReady->answer();
        }

        foreach ($screen->file_digest as $digest) {
            return new ScreenAnswer($this->shownOf($this->disk->read($digest), $request));
        }

        return ScreenLine::NotShown->answer();
    }

    /**
     * The finished file, cut to the part of the preview the frame asks for.
     */
    private function shownOf(string $html, ShowStillScreenRequest $request): string
    {
        foreach ($request->part() as $part) {
            return $this->drawing->cut($html, $part, $request->theme());
        }

        return $html;
    }

    /**
     * The screen with the id of its artifact, when the viewer may see the version it belongs to.
     *
     * @param  ArtifactScreen  $screen
     * @param  Gate  $gate
     * @return Option<array{ArtifactScreen, string}>
     */
    private static function withReadArtifact(ArtifactScreen $screen, Gate $gate): Option
    {
        return ArtifactVersion::queryUnder(Artifact::query())
            ->whereKey($screen->version_id)->option()
            ->filter(self::isViewable(?, $gate))
            ->map(self::screenOf($screen, ?));
    }

    /**
     * Whether the viewer may see the artifact of the version.
     */
    private static function isViewable(ArtifactVersion $version, Gate $gate): bool
    {
        return $gate->allows('view', $version->root);
    }

    /**
     * The screen with the id of the artifact of the version.
     *
     * @param  ArtifactScreen  $screen
     * @param  ArtifactVersion  $version
     * @return array{ArtifactScreen, string}
     */
    private static function screenOf(ArtifactScreen $screen, ArtifactVersion $version): array
    {
        return [$screen, $version->artifact_id];
    }
}
