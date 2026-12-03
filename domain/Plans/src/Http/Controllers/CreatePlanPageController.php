<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Contracts\ProjectDestination;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Http\Requests\CreatePlanRequest;
use Domain\Plans\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Files a plan from the create dialog and follows the server to the new plan's own page.
 */
final readonly class CreatePlanPageController
{
    #[Dispatches(CreatePlanCommand::class)]
    public function __invoke(
        CreatePlanRequest $request,
        CommandBus $commands,
        ProjectDestination $destination,
        Redirector $redirect,
    ): RedirectResponse {
        $project = $destination->projectFor($request->chosenProject());

        $id = $commands->run(new CreatePlanCommand(
            $request->title(),
            $request->brief(),
            $request->type(),
            $project,
        ));

        return $redirect->to(route('plans.plan', ['plan' => Plan::query()->findOrFail($id)->number], false), 303);
    }
}
