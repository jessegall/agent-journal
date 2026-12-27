<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderFieldData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\WayData;
use App\Http\Enums\StateTone;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Events\RepositoryPublicationEvent;
use Domain\Integrations\Http\Menus\RecloneMenuExtension;
use Domain\Integrations\Http\Setups\GithubSetupOption;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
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
 * they came from, the connection it uses, publishing a project that is on no repository yet, and GitHub as a way to get
 * files.
 */
final readonly class ProjectRepositoryPart implements ProjectPagePart
{
    public function __construct(
        private PublishableProjectReader $publishable,
        private GithubSetupOption $github,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        return $this->withAccount($this->withRepository($page, $projectId), $projectId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [RepositoryImportEvent::class, RepositoryPublicationEvent::class, IntegrationAccountEvent::class];
    }

    /**
     * The page with how the project came from GitHub, or how it can go there.
     */
    private function withRepository(ProjectPageData $page, string $projectId): ProjectPageData
    {
        foreach (RepositoryImport::query()->forProject($projectId)->newestNumberFirst()->option() as $newest) {
            return $this->withImport($page, $newest);
        }

        return $this->withPublishing($this->withWay($page), $projectId);
    }

    /**
     * The page with the GitHub connection the project uses, or a notice that it was disconnected.
     */
    private function withAccount(ProjectPageData $page, string $projectId): ProjectPageData
    {
        foreach (ProjectGithubAccount::query()->forProject($projectId)->option() as $chosen) {
            return $chosen->findAccount()
                ->map(static fn (IntegrationAccount $account): ProjectPageData => $page->withField(
                    self::fieldOf($account),
                ))
                ->getOrCall(fn (): ProjectPageData => $page->withNotice($this->goneNoticeOf($chosen)));
        }

        return $page;
    }

    /**
     * The connection by its name, which opens it.
     */
    private static function fieldOf(IntegrationAccount $account): ReaderFieldData
    {
        return ReaderFieldData::from([
            'label' => __('integrations.project_account.label'),
            'value' => $account->shortName(),
            'href' => route('integrations.show', $account->id),
        ]);
    }

    /**
     * That the connection of the project was disconnected, with the choice of another when the viewer has one.
     */
    private function goneNoticeOf(ProjectGithubAccount $chosen): ProjectNoticeData
    {
        $choose = PageActionData::dialog(
            __('integrations.project_account.choose'),
            DialogReferenceData::to(ChooseProjectGithubAccountCommand::class),
        );

        return ProjectNoticeData::from([
            'tone' => StateTone::Warn,
            'title' => __('integrations.project_account.gone_title'),
            'text' => __('integrations.project_account.gone_text', ['repository' => $chosen->repository]),
            'actions' => $this->hasAccounts() ? [$choose] : [],
        ]);
    }

    /**
     * Whether the viewer connected a GitHub account.
     */
    private function hasAccounts(): bool
    {
        return $this->publishable->githubAccountsOf($this->current->actor()) !== [];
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

        $fetchedAt = ProjectMomentData::at($import->updated_at, __('integrations.project_page.fetched_moment', [
            'branch' => $import->branch,
        ]));

        return $page->changingPlaces(self::placesWith(?, $commit, $fetched))->withMoments($fetchedAt);
    }

    /**
     * The places, that of the server with when its files were fetched and that of the repository with the commit.
     *
     * @param  list<ProjectPlaceData>  $places
     * @param  ProjectCommitData  $commit
     * @param  ProjectMovesData  $fetched
     * @return list<ProjectPlaceData>
     */
    private static function placesWith(array $places, ProjectCommitData $commit, ProjectMovesData $fetched): array
    {
        $changed = [];

        foreach ($places as $place) {
            $changed[] = match ($place->key) {
                ProjectPlaceData::SERVER => $place->withMoves($fetched),
                ProjectPlaceData::REPOSITORY => $place->withCommit($commit),
                default => $place,
            };
        }

        return $changed;
    }

    /**
     * The page with an empty place for the repository, which says that the project is being published or offers to do so.
     */
    private function withPublishing(ProjectPageData $page, string $projectId): ProjectPageData
    {
        foreach (RepositoryPublication::query()->runningFor($projectId)->option() as $publication) {
            $account = $publication->account;
            $note = __('integrations.project_page.publishing', ['service' => $account->service_name]);

            return self::withEmptyPlace($page, $account->icon(), $account->service_name, $note);
        }

        $accounts = $this->publishable->accountsOf($this->current->actor());

        if ($accounts === [] || $this->publishable->find($projectId)->isEmpty()) {
            return $page;
        }

        $publish = PageActionData::dialog(
            $this->publishable->publishLabelFor($accounts),
            DialogReferenceData::to(CreateRepositoryPublicationCommand::class),
        );

        foreach ($this->publishable->serviceOf($accounts) as $service) {
            $note = __('integrations.project_page.not_at_service', ['service' => $service]);

            return self::withEmptyPlace($page, $accounts[0]->icon(), $service, $note, $publish);
        }

        return self::withEmptyPlace(
            $page,
            Icon::Branch,
            __('integrations.form.clone_form.label'),
            __('integrations.project_page.no_repository'),
            $publish,
        );
    }

    /**
     * The page with a place for a repository that holds nothing yet.
     */
    private static function withEmptyPlace(
        ProjectPageData $page,
        Icon $icon,
        string $name,
        string $note,
        PageActionData ...$actions,
    ): ProjectPageData {
        $place = ProjectPlaceData::from([
            'key' => ProjectPlaceData::REPOSITORY,
            'icon' => $icon,
            'name' => $name,
            'isEmpty' => true,
            'note' => $note,
            'actions' => array_values($actions),
        ]);

        return $page->changingPlaces(static fn (array $places): array => [...$places, $place]);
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
