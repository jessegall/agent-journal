<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Commands\CancelPlan\CancelPlanCommand;
use Domain\Plans\Http\Requests\PlanEndRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class CancelPlanPageController
{
    #[DispatchesCommand(CancelPlanCommand::class)]
    public function __invoke(PlanEndRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new CancelPlanCommand(
            $request->planId(),
            $request->expectedRevision(),
            $request->text(),
            $request->expectedState(),
        ));

        return $responses->back();
    }
}
