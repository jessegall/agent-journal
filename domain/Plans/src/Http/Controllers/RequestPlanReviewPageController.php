<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Http\Requests\PlanReviewRequest;
use Illuminate\Http\RedirectResponse;

final readonly class RequestPlanReviewPageController
{
    /**
     * The one asking on the page reviews the plan there.
     */
    #[Dispatches(RequestPlanReviewCommand::class)]
    public function __invoke(
        PlanReviewRequest $request,
        CommandBus $commands,
        CurrentActor $actors,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new RequestPlanReviewCommand($request->planId(), [$actors->actor()]));

        return $responses->back();
    }
}
