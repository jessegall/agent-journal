<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\EditProjectGrantRequest;
use App\Projects\Commands\EditProjectGrant\EditProjectGrantCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Sets one agent's access to a project through the bus and returns to the Projects page; a refusal comes back as the
 * page's errors.
 */
final readonly class EditProjectGrantController
{
    #[Dispatches(EditProjectGrantCommand::class)]
    public function __invoke(
        string $project,
        string $agent,
        EditProjectGrantRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new EditProjectGrantCommand($project, $agent, $request->access(), $request->mode()));

        return $redirect->back(303);
    }
}
