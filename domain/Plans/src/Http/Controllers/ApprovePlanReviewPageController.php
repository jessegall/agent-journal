<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Plans\Commands\ApprovePlanReview\ApprovePlanReviewCommand;
use Domain\Plans\Http\Requests\PlanReviewRequest;
use Illuminate\Http\RedirectResponse;

final readonly class ApprovePlanReviewPageController
{
    #[DispatchesCommand(ApprovePlanReviewCommand::class)]
    public function __invoke(PlanReviewRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(
            new ApprovePlanReviewCommand($request->planId(), $request->editionNumber(), $request->requestKey()),
        );

        return $responses->back();
    }
}
