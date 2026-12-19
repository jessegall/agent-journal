<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\SystemBridge\Contracts\SystemBridge;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Models\Project;
use Illuminate\Http\Request;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The command that links the folder of the project being connected, or what stands in its place once its code is used or
 * gone; not found before the command way made a project.
 *
 * @implements PageResolver<LinkCommandData>
 */
final readonly class LinkCommandResolver implements PageResolver
{
    public function __construct(private Request $request, private SystemBridge $bridge) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): LinkCommandData
    {
        $project = Project::query()->findOrFail($this->projectId());

        $project->load('link');

        return LinkCommandData::from($project)->withBridgeOf($this->bridge);
    }

    /**
     * The id of the project being connected.
     */
    public function projectId(): string
    {
        $kept = SetupProjectData::fromSession($this->request->session())->getOrThrow(new NotFoundHttpException());

        return $kept->projectId;
    }
}
