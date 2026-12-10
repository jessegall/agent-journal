<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Commands\AssignPlanWork\AssignPlanWorkCommand;
use Domain\Plans\Http\Requests\PlanWorkRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class AssignPlanWorkPageController
{
    #[DispatchesCommand(AssignPlanWorkCommand::class)]
    public function __invoke(PlanWorkRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new AssignPlanWorkCommand($request->workRoot(), $request->toData()->recipient()));

        return $responses->back();
    }
}
