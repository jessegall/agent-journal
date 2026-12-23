<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\AllowFolderAgents\AllowFolderAgentsCommand;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\Requests\ProjectLinkAgentStoreRequest;
use Illuminate\Http\Response;

/**
 * Lets agents work in the folder whose key a machine sends, after its user allowed it there.
 */
final readonly class AllowFolderAgentsController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * The key with which the machine fetches the work of agents.
     */
    public function __invoke(ProjectLinkAgentStoreRequest $request): Response
    {
        $project = $request->project();

        $this->commands->dispatch(new AllowFolderAgentsCommand($project->id));

        $key = $project->refresh()->folderAgentsKey()->getOrThrow(ProjectRefused::notLinked());

        return new Response("key={$key}\n", headers: [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
