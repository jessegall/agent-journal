<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Connections\ProjectsRequest;
use App\Deprecated\Http\View\Projects\LinkedFolderSection;
use App\Deprecated\Http\View\Projects\ProjectHeaderData;
use App\Deprecated\Projects\Data\ProjectData;
use App\Deprecated\Projects\Enums\ProjectFolderDiagnostic;
use App\Deprecated\Projects\Models\HostMachineFolder;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The project the address names, with the state of its folder; a project the owner does not list is not found.
 *
 * @extends PageDataResolver<ProjectHeaderData>
 */
#[Scoped]
final class ProjectHeaderDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProjectsRequest $request,
    ) {}

    protected function resolveValue(): ProjectHeaderData
    {
        $project = $this->listedProject($this->request->targetId());
        $record = ProjectResolver::one($project->id)->resolve();
        $folder = $record->ready_folder->getOrElse(null);
        $linked = $record->linkedFolder;

        return ProjectHeaderData::from([
            'project' => $project,
            'hasReadyFolder' => $folder !== null,
            'isDisconnectable' => $folder !== null || $linked !== null,
            'linkedFolder' => $this->linkedFolderOf($linked),
            'isWritable' => $folder !== null && $folder->allows_direct_write,
            'allowsWorktrees' => $folder !== null && $folder->allows_worktrees,
            'worktreeDiagnostic' => ProjectFolderDiagnostic::sentenceFor($folder?->worktree_diagnostic),
        ]);
    }

    private function linkedFolderOf(HostMachineFolder|null $linked = null): LinkedFolderSection|Optional
    {
        if ($linked === null) {
            return Optional::create();
        }

        return LinkedFolderSection::fromHostMachineFolder($linked);
    }

    /**
     * The listed project of the address, read alone; one that is not listed, or whose folder was removed, is not found.
     */
    private function listedProject(string $id): ProjectData
    {
        $listed = Project::query()->withoutRemovedFolder()->whereKey($id)->option();

        return $listed->map(ProjectData::from(...))->getOrThrow(new NotFoundHttpException());
    }
}
