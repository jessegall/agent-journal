<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Projects\ProjectsPageLayout;
use App\Http\LiveEventList;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Pages\Projects\Resolvers\ProjectPageTargetDataResolver;
use App\Http\View\Projects\ProjectPageTargetData;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the Projects list, at its own address: the agents working in it and the others to give it to.
 */
#[TypeScript]
final class ProjectShowPage extends ProjectsPageLayout
{
    public const string ROUTE = 'connections.project';

    #[DataResolver(ProjectPageTargetDataResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
    public LiveProp|ProjectPageTargetData $target;

    #[Hidden, FromContainer(ProjectPageTargetDataResolver::class)]
    public ProjectPageTargetDataResolver $targetReader;

    protected function selectedKey(): string
    {
        return $this->targetReader->resolve()->project->id;
    }

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/projects/partials/ProjectReader');
    }
}
