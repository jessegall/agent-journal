<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Commands\FinishPlan\FinishPlanCommand;
use Domain\Plans\Http\Requests\PlanEndRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class FinishPlanPageController
{
    #[DispatchesCommand(FinishPlanCommand::class)]
    public function __invoke(PlanEndRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new FinishPlanCommand($request->planId(), $request->expectedRevision(), $request->text()));

        return $responses->back();
    }
}
