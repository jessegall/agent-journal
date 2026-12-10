<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Projects;

use App\Agents\Enums\AccessType;
use App\Http\Dtos\LiveListenerList;
use App\Http\Enums\PageData;
use App\Http\LiveValueMarker;
use App\Http\Pages\Projects\Resolvers\GithubAccountDataResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAttemptDataResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportAvailabilityDataResolver;
use App\Http\Pages\Projects\Resolvers\ProjectExportItemsDataResolver;
use App\Projects\Data\ProjectExportAttemptData;
use App\Projects\Models\Project;
use Illuminate\Contracts\Auth\Access\Gate;
use Inertia\ResponseFactory;

/**
 * Supplies the Add project dialog to pages that do not already list projects and folders: each value is its own
 * optional prop, read only when asked for, and none at all for a viewer who may not create a project.
 */
final readonly class ProjectDialogProvider
{
    public function __construct(
        private ResponseFactory $inertia,
        private LiveValueMarker $live,
        private Gate $gate,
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
        if ($this->gate->denies(AccessType::Create->ability(), Project::class)) {
            return [];
        }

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
