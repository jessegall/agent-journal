<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Layouts\Projects\ProjectsPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Pages\Projects\Resolvers\ProjectPageTargetResolver;
use App\Http\View\Projects\ProjectPageTargetData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the Projects list, at its own address: the agents working in it and the others to give it to.
 */
#[TypeScript]
final class ProjectShowPage extends ProjectsPageLayout
{
    public const string ROUTE = 'connections.project';

    #[Resolver(ProjectPageTargetResolver::class)]
    public ProjectPageTargetData $target;

    protected function selectedKey(): string
    {
        return $this->target->project->id;
    }

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/projects/partials/ProjectReader');
    }

    /**
     * The project page's live props and the project shown, which changes as it is renamed, checked or removed.
     *
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return [
            ...parent::liveProps(),
            'target',
        ];
    }
}
