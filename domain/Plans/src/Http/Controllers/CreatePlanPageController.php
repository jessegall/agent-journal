<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Http\Requests\CreatePlanRequest;
use Domain\Plans\Http\Resolvers\PlanProjectResolver;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Files a plan from the create dialog and follows the server to the new plan's own page.
 *
 * @deprecated
 */
final readonly class CreatePlanPageController
{
    #[DispatchesCommand(CreatePlanCommand::class)]
    public function __invoke(
        CreatePlanRequest $request,
        CommandBus $commands,
        PlanProjectResolver $project,
        Redirector $redirect,
    ): RedirectResponse {
        $projectId = $project->resolve();

        $id = $commands->run(new CreatePlanCommand(
            title: $request->title(),
            brief: $request->brief(),
            type: $request->type(),
            projectId: $projectId,
        ))->get();

        return $redirect->to(route('plans.plan', ['plan' => PlanResolver::one($id->id)->resolve()->number], false), 303);
    }
}
