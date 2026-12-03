<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\ReassignPlanWork\ReassignPlanWorkCommand;
use Domain\Plans\Http\Requests\PlanWorkRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class ReassignPlanWorkPageController
{
    #[Dispatches(ReassignPlanWorkCommand::class)]
    public function __invoke(PlanWorkRequest $request, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $assignment = $request->toData();

        $commands->run(
            new ReassignPlanWorkCommand($request->workRoot(), $assignment->expectedRoot(), $assignment->recipient()),
        );

        return $redirect->back(303);
    }
}
