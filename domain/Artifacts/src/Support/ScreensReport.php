<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Records\RecordReference;
use Domain\Artifacts\Dto\ScreensNotice;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;

/**
 * Makes the notice of what the screens of a version do not show.
 */
final readonly class ScreensReport
{
    /**
     * The notice for the one who published; none when every screen shows all of it.
     *
     * @param  ArtifactScreensMade  $event
     * @return list<ScreensNotice>
     */
    public function noticeOf(ArtifactScreensMade $event): array
    {
        $artifact = Artifact::query()->whereKey($event->artifactId)->first();
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($event->versionId)->first();

        if ($artifact === null || $version === null) {
            return [];
        }

        $screens = $this->screensOf($version->id);

        if ($screens === []) {
            return [];
        }

        $reference = RecordReference::of($artifact)->toText();

        return [ScreensNotice::of($event, $reference, $version->number, $screens)];
    }

    /**
     * The screens of the version that do not show all they hold.
     *
     * @param  string  $versionId
     * @return list<ArtifactScreen>
     */
    private function screensOf(string $versionId): array
    {
        $screens = ArtifactScreen::query()->forVersion($versionId)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get();

        return array_values(array_filter($screens->all(), self::isShort(...)));
    }

    /**
     * @param  ArtifactScreen  $screen
     * @return bool
     */
    private static function isShort(ArtifactScreen $screen): bool
    {
        return $screen->reason->isDefined() || ! empty($screen->left_out['notes']);
    }
}
