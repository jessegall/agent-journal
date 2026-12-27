<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\StopFolderAgents\StopFolderAgentsCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Http\Requests\ProjectLinkAgentEndRequest;
use Illuminate\Http\Response;

/**
 * Ends the work of agents in the folder whose key a machine sends.
 */
final readonly class StopFolderAgentsController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * No content, once the key of the agents works no more.
     */
    public function __invoke(ProjectLinkAgentEndRequest $request): Response
    {
        $project = $request->project();

        $this->commands->dispatch(new StopFolderAgentsCommand($project->id, ShownLinkData::ofProject($project)));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
