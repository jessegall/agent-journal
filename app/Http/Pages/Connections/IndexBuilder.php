<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\Index as ConnectedProjectsPageData;
use App\Web\Creation\SurfaceContext;

use App\Connections\ConnectedProjects;
use App\Http\Pages\Connections\ConnectionsIndex;
use App\Http\Requests\Connections\ConnectProjectRequest;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;

final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(
        private ConnectedProjects $projects,
        private PageFormRequests $requests,
        private ConnectionsIndex $layout,
    ) {}

    public function build(SurfaceContext $context): ConnectedProjectsPageData
    {
        $visit = $context->visit();

        $request = $this->requests->forVisit(ConnectProjectRequest::class, $visit);
        $connections = $this->projects->read($request->cursors(), $request->repositoryQuery());

        return ConnectedProjectsPageData::build()
            ->shown($this->layout->of($connections, $request->returnAddress()))
            ->finish();
    }
}
