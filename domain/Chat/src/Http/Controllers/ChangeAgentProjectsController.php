<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use Domain\Chat\Http\Requests\ChangeAgentProjectsRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ChangeAgentProjectsController
{
    #[DispatchesCommand(ChangeAgentProjectsCommand::class)]
    public function __invoke(
        ChangeAgentProjectsRequest $request,
        string $agent,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->toData()->command($agent));

        return $responses->back();
    }
}
