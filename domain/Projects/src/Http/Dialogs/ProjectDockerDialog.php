<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Data\DockerFolderData;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectDockerData;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Support\Number;
use Override;

/**
 * The project's own Docker, read when its dialog opens: each folder's daemon as Docker reports it now, and the disk.
 */
#[DialogComponent('components/docker/ProjectDockerDialog')]
final readonly class ProjectDockerDialog implements PageDialog
{
    /**
     * What the switch changes on the page, read again once it ran: this dialog, the reader and the list's menus.
     */
    private const array CHANGED_PROPS = ['reader', 'results'];

    public function __construct(
        private DialogRequest $request,
        private ProjectDockerRunner $docker,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): ProjectDockerData
    {
        $project = Project::query()->findOrFail($this->request->recordId());
        $space = $this->docker->diskSpace();
        $free = Number::fileSize($space->freeBytes);
        $total = Number::fileSize($space->totalBytes);
        $folders = array_map($this->folderOf(...), $project->dockerStores->all());

        return ProjectDockerData::from([
            'note' => __('projects.docker.note'),
            'diskLabel' => __('projects.docker.disk'),
            'disk' => __('projects.docker.disk_space', [
                'free' => $free,
                'total' => $total,
            ]),
            'folders' => $folders,
            'emptyNotice' => self::emptyNoticeOf($project),
            'switchAction' => ProjectActionsData::dockerSwitchOf($project)->reading(self::CHANGED_PROPS),
        ]);
    }

    /**
     * What stands in place of the folders while none has used Docker: that it is off, or that it has not run yet.
     */
    private static function emptyNoticeOf(Project $project): string
    {
        if ($project->is_docker_allowed) {
            return __('projects.docker.not_used');
        }

        return __('projects.docker.off');
    }

    /**
     * Whether the store's daemon runs now, in words.
     */
    private function stateOf(FolderDocker $store): string
    {
        if ($store->status->is(ProjectDockerStatus::Refused)) {
            return __('projects.docker.refused');
        }

        if ($this->docker->isRunning($store->asResource())) {
            return __('projects.docker.running');
        }

        return __('projects.docker.stopped');
    }

    /**
     * The store's folder by its label, whether its Docker runs now, and when an agent last used it.
     */
    private function folderOf(FolderDocker $store): DockerFolderData
    {
        return DockerFolderData::from([
            'heading' => $store->folderLabel(),
            'stateLabel' => __('projects.docker.state'),
            'state' => $this->stateOf($store),
            'lastUsedLabel' => __('projects.docker.last_used'),
            'lastUsed' => $store->used_at->since(),
        ]);
    }
}
