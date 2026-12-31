<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\Dto\ScreensNotice;
use Domain\Artifacts\Dto\ScreensStanding;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Illuminate\Container\Attributes\Singleton;

/**
 * Reads what the screens of a version do not show, and makes the notice of it.
 */
#[Singleton]
final readonly class ScreensReport
{
    /**
     * The notice for the one who published; none when every screen shows all of it.
     *
     * @param  ArtifactScreensMade  $event
     * @param  ScreensStanding  $made  where the screens of the event's version stand
     * @return list<ScreensNotice>
     */
    public function noticeOf(ArtifactScreensMade $event, ScreensStanding $made): array
    {
        if ($made->short === []) {
            return [];
        }

        $reference = RecordReference::to(Artifact::class, $event->artifactId)->toText();

        return [ScreensNotice::of($event, $reference, $made->version, $made->short)];
    }

    /**
     * Where the screens of the event's version stand.
     *
     * @param  ArtifactScreensMade  $event
     * @return ScreensStanding
     */
    public function madeStandingOf(ArtifactScreensMade $event): ScreensStanding
    {
        return $this->standingFor($event->number, $event->versionId, $event->version);
    }

    /**
     * Where the screens of the newest version stand, which is the event's version unless a newer one was published.
     *
     * @param  ArtifactScreensMade  $event
     * @param  ScreensStanding  $made  where the screens of the event's version stand
     * @return Option<ScreensStanding>
     */
    public function newestStandingOf(ArtifactScreensMade $event, ScreensStanding $made): Option
    {
        if ($made->version === $event->newest) {
            return new Some($made);
        }

        return $this->standingOf($event->artifactId);
    }

    /**
     * Where the screens of the newest version stand; none when the artifact is gone.
     *
     * @param  string  $artifactId
     * @return Option<ScreensStanding>
     */
    public function standingOf(string $artifactId): Option
    {
        foreach (Artifact::findById($artifactId) as $artifact) {
            foreach ($artifact->versionNumbered($artifact->version) as $version) {
                return new Some($this->standingFor($artifact->number, $version->id, $version->number));
            }
        }

        return new None();
    }

    /**
     * Where the screens of the version stand, read once.
     *
     * @param  int  $number  the number of the artifact
     * @param  string  $versionId
     * @param  int  $version
     * @return ScreensStanding
     */
    private function standingFor(int $number, string $versionId, int $version): ScreensStanding
    {
        $screens = $this->allScreensOf($versionId);
        $isPending = array_any($screens, static fn (ArtifactScreen $screen): bool => $screen->isWaiting());
        $broken = array_values(array_filter($screens, self::isNotShown(...)));
        $short = array_values(array_filter($screens, self::isShort(...)));

        return new ScreensStanding($number, $version, $isPending, $broken, $short);
    }

    /**
     * @param  string  $versionId
     * @return list<ArtifactScreen>
     */
    private function allScreensOf(string $versionId): array
    {
        $screens = ArtifactScreen::query()->forVersion($versionId)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get();

        return $screens->values()->all();
    }

    /**
     * Whether the screen is given up with a reason.
     */
    private static function isNotShown(ArtifactScreen $screen): bool
    {
        return $screen->state->is(ScreenState::NotShown);
    }

    /**
     * Whether the screen lacks something it was given.
     */
    private static function isShort(ArtifactScreen $screen): bool
    {
        return $screen->reason->isDefined() || $screen->leftOutNotes() !== [];
    }
}
