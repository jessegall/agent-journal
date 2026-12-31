<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectNoticeData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FolderWorkQueue;

/**
 * Reads what is wrong with a project or waits for its user, for the top of its page.
 */
final readonly class ProjectNoticeReader
{
    /**
     * The line that gives the server access to a folder that waits for it.
     */
    private const string ACCESS_LINE = './scripts/folder-access.sh';

    public function __construct(private FolderWorkQueue $queue) {}

    /**
     * Files that went missing first, then work that failed, a folder that waits for access or for its command, and a
     * user's machine that is not connected.
     *
     * @param  Project  $project
     * @return list<ProjectNoticeData>
     */
    public function noticesOf(Project $project): array
    {
        $missing = $project->storages->filter(
            static fn (ProjectStorage $storage): bool => $storage->status->isReconnectable(),
        );

        $waiting = $project->storages->filter(static fn (ProjectStorage $storage): bool => $storage->awaitsAccess());

        return [
            ...$missing->map(self::missingNoticeOf(...))->values(),
            ...Option::fromValue($project->lastOperation)
                ->filter(self::isShownFailure(...))
                ->map(self::failureNoticeOf($project, ?)),
            ...$waiting->map(self::accessNoticeOf($project, ?))
                ->values(),
            ...$project->linkCommand()->map(self::commandNoticeOf(...)),
            ...$this->offlineLinkOf($project)
                ->map(self::offlineNoticeOf($project, ?)),
        ];
    }

    /**
     * The project's link while agents may work on its machine and that is not connected.
     *
     * @param  Project  $project
     * @return Option<ProjectLink>
     */
    public function offlineLinkOf(Project $project): Option
    {
        return Option::fromValue($project->link)
            ->filter(static fn (ProjectLink $link): bool => $link->allowsAgents())
            ->filterNot(fn (ProjectLink $link): bool => $this->queue->isMachineOnline($link->agents_key_digest));
    }

    /**
     * Files that went missing, changed or were refused, with why and Reconnect.
     */
    private static function missingNoticeOf(ProjectStorage $storage): ProjectNoticeData
    {
        $title = __('projects.reader.notice.storage', [
            'storage' => $storage->label(),
            'status' => $storage->status->label(),
        ]);

        $sentences = [...$storage->note, __('projects.reader.notice.reconnect')];

        return ProjectNoticeData::from([
            'tone' => StateTone::Danger,
            'title' => $title,
            'text' => implode(' ', $sentences),
            'actions' => [ProjectActionsData::reconnectActionOf($storage)],
        ]);
    }

    /**
     * Whether the work failed and is no import, which has a notice of its own with a new try.
     */
    private static function isShownFailure(StorageOperation $operation): bool
    {
        return $operation->hasFailed() && $operation->type->isNot(StorageOperationType::Fill);
    }

    /**
     * Work on the files that failed, with why.
     */
    private static function failureNoticeOf(Project $project, StorageOperation $operation): ProjectNoticeData
    {
        return ProjectNoticeData::from([
            'tone' => StateTone::Danger,
            'title' => $operation->type->failedLabel(),
            'text' => $operation->outcome->getOrElse(__('projects.reader.notice.no_reason')),
            'actions' => self::actionsOnFailed($project, $operation),
        ]);
    }

    /**
     * Try again, for a repository that could not be made.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return list<PageActionData>
     */
    private static function actionsOnFailed(Project $project, StorageOperation $operation): array
    {
        if (! $operation->hasFailedRepository()) {
            return [];
        }

        return [ProjectActionsData::retryRepositoryActionOf($project)];
    }

    /**
     * A folder that waits for the server's access, with the line to run there and Cancel request.
     */
    private static function accessNoticeOf(Project $project, ProjectStorage $storage): ProjectNoticeData
    {
        return ProjectNoticeData::from([
            'tone' => StateTone::Warn,
            'title' => __('projects.reader.notice.storage', [
                'storage' => $storage->label(),
                'status' => $storage->status->label(),
            ]),
            'text' => __('projects.reader.run_on_server'),
            'command' => self::ACCESS_LINE,
            'actions' => [ProjectActionsData::cancelActionOf($project, $storage)],
        ]);
    }

    /**
     * A link that waits for its folder, with the line to run there.
     */
    private static function commandNoticeOf(string $command): ProjectNoticeData
    {
        return ProjectNoticeData::from([
            'tone' => StateTone::Quiet,
            'title' => __('projects.link_status.label.waiting_for_its'),
            'text' => __('projects.reader_link_line'),
            'command' => $command,
        ]);
    }

    /**
     * A user's machine that is not connected, and whether agents can go on without it.
     */
    private static function offlineNoticeOf(Project $project, ProjectLink $link): ProjectNoticeData
    {
        $hasServerFiles = $project->readySources->isNotEmpty();
        $computer = $link->machine->getOrElse(__('projects.page.places.computer'));

        return ProjectNoticeData::from([
            'tone' => StateTone::Warn,
            'title' => __('projects.page.notices.offline', ['computer' => $computer]),
            'text' => $hasServerFiles
                ? __('projects.page.notices.agents_go_on')
                : __('projects.page.notices.agents_wait'),
        ]);
    }
}
