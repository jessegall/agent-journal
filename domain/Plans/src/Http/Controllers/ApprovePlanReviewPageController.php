<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Commands\ApprovePlanReview\ApprovePlanReviewCommand;
use Domain\Plans\Http\Requests\PlanReviewRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ApprovePlanReviewPageController
{
    #[DispatchesCommand(ApprovePlanReviewCommand::class)]
    public function __invoke(PlanReviewRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(
            new ApprovePlanReviewCommand($request->planId(), $request->editionNumber(), $request->requestKey()),
        );

        return $responses->back();
    }
}
