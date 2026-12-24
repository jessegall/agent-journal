<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Data\DockerFolderData;
use Domain\Projects\Data\ProjectDockerData;
use Domain\Projects\Http\Support\DockerStateReader;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Support\Number;
use Override;

/**
 * The project's own Docker, read when its dialog opens: each folder's daemon as Docker reports it now, and the disk.
 */
#[Policy(Project::class, Authorize::Update)]
#[DialogComponent('components/docker/ProjectDockerDialog')]
final readonly class ProjectDockerDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private ProjectDockerRunner $docker,
        private DockerStateReader $states,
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
     * The store's folder by its label, whether its Docker runs now, and when an agent last used it.
     */
    private function folderOf(FolderDocker $store): DockerFolderData
    {
        return DockerFolderData::from([
            'heading' => $store->folderLabel(),
            'stateLabel' => __('projects.docker.state'),
            'state' => $this->states->stateOf($store)->label(),
            'lastUsedLabel' => __('projects.docker.last_used'),
            'lastUsed' => $store->used_at->since(),
        ]);
    }
}
