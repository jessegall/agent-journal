<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Commands\ReassignPlanWork\ReassignPlanWorkCommand;
use Domain\Plans\Http\Requests\PlanWorkRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ReassignPlanWorkPageController
{
    #[DispatchesCommand(ReassignPlanWorkCommand::class)]
    public function __invoke(PlanWorkRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $assignment = $request->toData();

        $commands->run(
            new ReassignPlanWorkCommand($request->workRoot(), $assignment->expectedRoot(), $assignment->recipient()),
        );

        return $responses->back();
    }
}
