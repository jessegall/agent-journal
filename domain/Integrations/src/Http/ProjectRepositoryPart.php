<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\WayData;
use App\Http\Enums\StateTone;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Events\RepositoryPublicationEvent;
use Domain\Integrations\Http\Menus\RecloneMenuExtension;
use Domain\Integrations\Http\Setups\GithubSetupOption;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Support\PublishableProjectReader;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectCommitData;
use Domain\Projects\Data\ProjectMomentData;
use Domain\Projects\Data\ProjectMovesData;
use Domain\Projects\Data\ProjectNoticeData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectPlaceData;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The GitHub side of a project on its page: that its files are being brought in or could not be, the branch and commit
 * they came from, publishing a project that is on no repository yet, and GitHub as a way to get files.
 */
final readonly class ProjectRepositoryPart implements ProjectPagePart
{
    public function __construct(private PublishableProjectReader $publishable, private GithubSetupOption $github) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        foreach (RepositoryImport::query()->forProject($projectId)->newestNumberFirst()->option() as $newest) {
            return $this->withImport($page, $newest);
        }

        return $this->withPublishing($this->withWay($page), $projectId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [RepositoryImportEvent::class, RepositoryPublicationEvent::class];
    }

    /**
     * The page with how the newest import of the project stands.
     */
    private function withImport(ProjectPageData $page, RepositoryImport $newest): ProjectPageData
    {
        return match ($newest->status) {
            RepositoryImportStatus::Waiting => $page->withoutFiles(
                ReaderStateData::of(__('integrations.project_page.state.coming'), StateTone::Waiting),
                self::comingNoticeOf($newest),
            ),
            RepositoryImportStatus::Failed => self::withFailure($page, $newest),
            RepositoryImportStatus::Cloned => self::withOrigin($page, $newest),
        };
    }

    /**
     * That the files are being brought in, from which repository and branch.
     */
    private static function comingNoticeOf(RepositoryImport $import): ProjectNoticeData
    {
        return ProjectNoticeData::from([
            'tone' => StateTone::Busy,
            'title' => __('integrations.project_page.coming.title'),
            'text' => __('integrations.project_page.coming.text', [
                'repository' => $import->repository,
                'branch' => $import->branch,
            ]),
        ]);
    }

    /**
     * The page with why the files could not be fetched and Clone again; a project that got files another way keeps its state.
     */
    private static function withFailure(ProjectPageData $page, RepositoryImport $import): ProjectPageData
    {
        $notice = ProjectNoticeData::from([
            'tone' => StateTone::Danger,
            'title' => __('integrations.project_page.failed.title'),
            'text' => $import->note->getOrElse(__('integrations.project_page.failed.no_reason')),
            'actions' => [...RecloneMenuExtension::actionOf($import)],
        ]);

        if ($page->files instanceof Optional) {
            $state = ReaderStateData::of(__('integrations.project_page.state.failed'), StateTone::Danger);

            return $page->withoutFiles($state, $notice);
        }

        return $page->withNotice($notice);
    }

    /**
     * The page with when the files were fetched, and from which branch and commit, at the place of the repository.
     */
    private static function withOrigin(ProjectPageData $page, RepositoryImport $import): ProjectPageData
    {
        $commit = ProjectCommitData::from([
            'branch' => $import->branch,
            'commit' => $import->shortCommit(),
        ]);

        $fetched = ProjectMovesData::from([
            'line' => __('integrations.project_page.fetched', ['time' => $import->updated_at?->ago()]),
        ]);

        $change = static function (array $places) use ($commit, $fetched): array {
            $changed = [];

            foreach ($places as $place) {
                $changed[] = match ($place->key) {
                    ProjectPlaceData::SERVER => $place->withMoves($fetched),
                    ProjectPlaceData::REPOSITORY => $place->withCommit($commit),
                    default => $place,
                };
            }

            return $changed;
        };

        $text = __('integrations.project_page.fetched_moment', ['branch' => $import->branch]);

        return $page->changingPlaces($change)->withMoments(ProjectMomentData::at($import->updated_at, $text));
    }

    /**
     * The page with GitHub as an empty place, which says that the project is being published or offers to do so.
     */
    private function withPublishing(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $isPublishing = RepositoryPublication::query()->runningFor($projectId)->exists();

        if ($isPublishing) {
            return self::withGithub($page, __('integrations.project_page.publishing'));
        }

        if (! $this->isPublishOffered($projectId)) {
            return $page;
        }

        $publish = PageActionData::dialog(
            __('integrations.publish_form.label'),
            DialogReferenceData::to(CreateRepositoryPublicationCommand::class),
        );

        return self::withGithub($page, __('integrations.project_page.not_on_github'), $publish);
    }

    /**
     * Whether the project can go to GitHub, through an account that is connected.
     */
    private function isPublishOffered(string $projectId): bool
    {
        return $this->publishable->find($projectId)->isDefined() && $this->publishable->githubAccounts() !== [];
    }

    /**
     * The page with GitHub as a place that holds nothing yet.
     */
    private static function withGithub(ProjectPageData $page, string $note, PageActionData ...$actions): ProjectPageData
    {
        $github = ProjectPlaceData::from([
            'key' => ProjectPlaceData::REPOSITORY,
            'icon' => Icon::Github,
            'name' => __('projects.page.places.github'),
            'isEmpty' => true,
            'note' => $note,
            'actions' => array_values($actions),
        ]);

        return $page->changingPlaces(static fn (array $places): array => [...$places, $github]);
    }

    /**
     * The page with a repository of GitHub as a way to get files, while the service is offered.
     */
    private function withWay(ProjectPageData $page): ProjectPageData
    {
        if (! $this->github->isOffered()) {
            return $page;
        }

        foreach ($this->github->dialogOption()->dialog as $dialog) {
            return $page->withWay(WayData::dialog(
                Icon::Github,
                $dialog,
                __('integrations.project_page.way.title'),
                __('integrations.project_page.way.line'),
            ));
        }

        return $page;
    }
}
