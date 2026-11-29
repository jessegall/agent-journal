<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Connections\ConnectedProjects;
use App\Http\Pages\Connections\ConnectionsIndex;
use App\Http\Requests\Connections\ConnectProjectRequest;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\PageBuilder;
use Illuminate\Http\Request;

final readonly class ConnectProjectPageBuilder implements PageBuilder
{
    public function __construct(
        private ConnectedProjects $projects,
        private PageFormRequests $requests,
        private ConnectionsIndex $layout,
    ) {}

    public function build(Request $visit): ConnectedProjectsPageData
    {
        $request = $this->requests->forVisit(ConnectProjectRequest::class, $visit);
        $connections = $this->projects->read($request->cursors(), $request->repositoryQuery());

        return ConnectedProjectsPageData::build()
            ->shown($this->layout->of($connections, $request->returnAddress()))
            ->finish();
    }
}
