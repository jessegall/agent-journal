<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Projects;

use App\Deprecated\Http\Dtos\LiveListenerList;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\LiveValueMarker;
use App\Deprecated\Http\Pages\Projects\Resolvers\GithubAccountDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportAttemptDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportAvailabilityDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectExportItemsDataResolver;
use App\Deprecated\Projects\Data\ProjectExportAttemptData;
use Inertia\ResponseFactory;

/**
 * Supplies the Add project dialog to pages that do not already list projects and folders: each value is its own
 * optional prop, read only when asked for.
 *
 * @deprecated
 */
final readonly class ProjectDialogProvider
{
    public function __construct(
        private ResponseFactory $inertia,
        private LiveValueMarker $live,
        private ProjectExportItemsDataResolver $exports,
        private ProjectExportAttemptDataResolver $attempt,
        private ProjectExportAvailabilityDataResolver $availability,
        private GithubAccountDataResolver $github,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function onRequest(): array
    {
        $projects = [PageData::Projects];
        $exports = $this->inertia->optional($this->exports->resolve(...));
        $attempt = $this->inertia->optional($this->followedAttempt(...));
        $availability = $this->inertia->optional($this->availability->resolve(...));
        $github = $this->inertia->optional($this->github->resolve(...));

        return [
            'exportItems' => $this->live->markOn($exports, $projects),
            'exportAttempt' => $attempt,
            'exportAvailability' => $this->live->markOn($availability, $projects),
            'githubAccount' => $this->live->markOn($github, [PageData::Accounts]),
        ];
    }

    /**
     * The open request found once, live on its own event for a signed-in viewer; as it is for a guest or when none is
     * open.
     */
    private function followedAttempt(): mixed
    {
        $attempt = $this->attempt->resolve();
        $subject = $this->attempt->liveSubject();

        if ($subject === null) {
            return $attempt;
        }

        return $this->live->listenersOn([PageData::ExportAttempt->eventNameFor($subject)])
            ->map(fn (LiveListenerList $listeners) => $this->liveAttempt($attempt, $listeners))
            ->getOrElse($attempt);
    }

    private function liveAttempt(ProjectExportAttemptData|null $attempt, LiveListenerList $listeners): mixed
    {
        return $this->inertia->live($attempt, $listeners->events, $listeners->channel);
    }
}
