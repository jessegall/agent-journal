<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Plans\Commands\CancelPlanReview\CancelPlanReviewCommand;
use Domain\Plans\Http\Requests\PlanReviewRequest;
use Illuminate\Http\RedirectResponse;

final readonly class CancelPlanReviewPageController
{
    #[DispatchesCommand(CancelPlanReviewCommand::class)]
    public function __invoke(PlanReviewRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new CancelPlanReviewCommand($request->planId()));

        return $responses->back();
    }
}
