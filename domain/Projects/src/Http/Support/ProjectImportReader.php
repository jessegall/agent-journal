<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Domain\Projects\Contracts\ImportSource;
use Domain\Projects\Data\ProjectNoticeData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\ImportSourceFinder;
use Domain\Projects\Support\RepositoryHostReader;
use Spatie\LaravelData\Optional;

/**
 * Reads how the newest import of a project stands for its page, and the action that tries a failed one again.
 */
final readonly class ProjectImportReader
{
    public function __construct(
        private RepositoryHostReader $hosts,
        private ImportSourceFinder $sources,
        private CurrentActor $current,
    ) {}

    /**
     * The page with the files that are coming, or with why they did not come.
     */
    public function withImport(ProjectPageData $page, Project $project): ProjectPageData
    {
        foreach (Option::fromValue($project->lastFill) as $fill) {
            return match ($fill->status) {
                StorageOperationStatus::Running => $page->withoutFiles(
                    ReaderStateData::of(__('projects.page.import.state.coming'), StateTone::Waiting),
                    $this->comingNoticeOf($project),
                ),
                StorageOperationStatus::Failed => $this->withFailure($page, $project, $fill),
                StorageOperationStatus::Done => $page,
            };
        }

        return $page;
    }

    /**
     * Bringing the files once more; none unless the newest import failed and the viewer may use its source.
     *
     * @param  Project  $project
     * @return Option<PageActionData>
     */
    public function retryOf(Project $project): Option
    {
        $viewer = $this->current->actor();

        return Option::fromValue($project->lastFill)
            ->filter(static fn (StorageOperation $fill): bool => $fill->hasFailed())
            ->filter($this->canBeBroughtAgain(?, $viewer))
            ->map(static fn (): PageActionData => self::actionOn($project));
    }

    /**
     * The action, which asks first.
     */
    private static function actionOn(Project $project): PageActionData
    {
        $action = PageActionData::ofCommand(
            __('projects.page.import.again'),
            RetryProjectImportCommand::class,
            $project->id,
            ['notice' => __('projects.page.import.again_started')],
        );

        return $action->withConfirm(__('projects.page.import.again_question'));
    }

    /**
     * That the files are being brought in, from which repository and branch.
     */
    private function comingNoticeOf(Project $project): ProjectNoticeData
    {
        $origin = [
            ...$project->remote->map($this->hosts->nameOf(...)),
            ...$project->branch,
            __('projects.page.import.coming.chats_wait'),
        ];

        return ProjectNoticeData::from([
            'tone' => StateTone::Busy,
            'title' => __('projects.page.import.coming.title'),
            'text' => implode(' · ', $origin),
        ]);
    }

    /**
     * The page with why the files did not come; a project that got files another way keeps its state.
     */
    private function withFailure(ProjectPageData $page, Project $project, StorageOperation $fill): ProjectPageData
    {
        $notice = ProjectNoticeData::from([
            'tone' => StateTone::Danger,
            'title' => __('projects.page.import.failed.title'),
            'text' => $fill->outcome->getOrElse(__('projects.reader.notice.no_reason')),
            'actions' => [...$this->retryOf($project)],
        ]);

        if ($page->files instanceof Optional) {
            $state = ReaderStateData::of(__('projects.page.import.state.failed'), StateTone::Danger);

            return $page->withoutFiles($state, $notice);
        }

        return $page->withNotice($notice);
    }

    /**
     * Whether what the fill brought can be brought again by the viewer.
     */
    private function canBeBroughtAgain(StorageOperation $fill, Actor $viewer): bool
    {
        return $this->sources->find($fill->id)
            ->filter(static fn (ImportSource $source): bool => $source->canBringAgain($fill->id, $viewer))
            ->isDefined();
    }
}
