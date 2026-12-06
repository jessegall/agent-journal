<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Plans\Commands\RequestPlanChanges\RequestPlanChangesCommand;
use Domain\Plans\Http\Requests\PlanReviewRequest;
use Illuminate\Http\RedirectResponse;

final readonly class RequestPlanChangesPageController
{
    #[DispatchesCommand(RequestPlanChangesCommand::class)]
    public function __invoke(PlanReviewRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new RequestPlanChangesCommand(
            $request->planId(),
            $request->editionNumber(),
            $request->requestKey(),
            $request->reason(),
        ));

        return $responses->back();
    }
}
