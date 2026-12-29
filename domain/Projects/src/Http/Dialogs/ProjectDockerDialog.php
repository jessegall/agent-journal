<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Docker\Dto\DiskSpace;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Data\DockerFolderData;
use Domain\Projects\Data\ProjectDockerData;
use Domain\Projects\Enums\DockerState;
use Domain\Projects\Jobs\MeasureDockerDisk;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\KeptDockerDisk;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Number;
use Override;

/**
 * The project's own Docker as last recorded: each folder's state and the disk, which opening measures again.
 */
#[Policy(Project::class, Authorize::Update)]
#[DialogComponent('components/docker/ProjectDockerDialog')]
final readonly class ProjectDockerDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private KeptDockerDisk $disk,
        private Dispatcher $jobs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): ProjectDockerData
    {
        $project = Project::query()->findOrFail($this->request->recordId());
        $disk = $this->disk->last()->map(self::diskOf(...))->getOrElse(__('projects.docker.unknown'));
        $folders = array_map($this->folderOf(...), $project->dockerStores->all());

        $this->jobs->dispatch(new MeasureDockerDisk());

        return ProjectDockerData::from([
            'note' => __('projects.docker.note'),
            'diskLabel' => __('projects.docker.disk'),
            'disk' => $disk,
            'folders' => $folders,
            'emptyNotice' => self::emptyNoticeOf($project),
        ]);
    }

    /**
     * The free and total room of the disk in words.
     */
    private static function diskOf(DiskSpace $space): string
    {
        return __('projects.docker.disk_space', [
            'free' => Number::fileSize($space->freeBytes),
            'total' => Number::fileSize($space->totalBytes),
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
     * The store's folder by its label, the recorded state of its Docker, and when an agent last used it.
     */
    private function folderOf(FolderDocker $store): DockerFolderData
    {
        return DockerFolderData::from([
            'heading' => $store->folderLabel(),
            'stateLabel' => __('projects.docker.state'),
            'state' => DockerState::of($store->status)->label(),
            'lastUsedLabel' => __('projects.docker.last_used'),
            'lastUsed' => $store->used_at->since(),
        ]);
    }
}
