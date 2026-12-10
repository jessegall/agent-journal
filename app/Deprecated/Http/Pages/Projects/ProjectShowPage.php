<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Projects\ProjectsPageLayout;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use App\Deprecated\Http\Pages\Projects\Resolvers\AssignedAgentsDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\OtherAgentsDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectFolderDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectHeaderDataResolver;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectWorktreesDataResolver;
use App\Deprecated\Http\Requests\Connections\ProjectsRequest;
use App\Deprecated\Http\View\Projects\ProjectAgentList;
use App\Deprecated\Http\View\Projects\ProjectHeaderData;
use App\Deprecated\Http\View\Projects\ProjectWorktreeList;
use App\Deprecated\Projects\Data\ProjectExportListItemData;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the Projects list, at its own address: the agents working in it and the others to give it to.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectShowPage extends ProjectsPageLayout
{
    public const string ROUTE = 'connections.project';

    /**
     * The project the address names and the state of its folder.
     */
    #[DataResolver(ProjectHeaderDataResolver::class, invalidatedBy: [PageData::Projects])]
    public LiveProp|ProjectHeaderData $project;

    /**
     * The page of agents that work in the project.
     */
    #[DataResolver(AssignedAgentsDataResolver::class, invalidatedBy: [PageData::Projects])]
    public LiveProp|ProjectAgentList $assignedAgents;

    /**
     * The page of agents outside the project, who may be given it.
     */
    #[DataResolver(OtherAgentsDataResolver::class, invalidatedBy: [PageData::Projects])]
    public LiveProp|ProjectAgentList $otherAgents;

    /**
     * The page of the agents' worktrees in the project.
     */
    #[DataResolver(ProjectWorktreesDataResolver::class, invalidatedBy: [PageData::Projects])]
    public LiveProp|ProjectWorktreeList $worktrees;

    /**
     * The project's connected folder, none when it has none; the first paint draws it, so it is sent with the page.
     */
    #[DataResolver(ProjectFolderDataResolver::class, invalidatedBy: [PageData::Projects])]
    public LiveProp|ProjectExportListItemData|null $projectFolder;

    #[Hidden, FromContainer(ProjectsRequest::class)]
    public ProjectsRequest $request;

    /**
     * The project's id as the address names it, so the list marks its row without reading the project.
     */
    protected function selectedKey(): string
    {
        return $this->request->targetId();
    }

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/projects/partials/ProjectReader');
    }
}
